<?php
declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — CUSTOMER BOOKINGS API
   File: api/bookings.php

   New file in the existing api/ folder. It exists because
   My_bookings.js read the customer's bookings only from
   localStorage, so an admin status change could never reach the
   customer and the list vanished on another device.

   GET  ?list=1  -> the signed-in customer's own bookings + items
   POST action=cancel -> request cancellation of one's own booking

   Ownership is enforced in SQL (user_id = session user), so a
   customer can never read or cancel another customer's booking.
============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/payment_accounting.php';
require_once __DIR__ . '/booking_availability.php';

function bkJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function bkUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (is_array($user) && !empty($user['id'])) {
        return $user;
    }
    // Match the alternate user_id session key accepted by Book_Now.php.
    $sessionId = $_SESSION['user_id'] ?? null;
    $validatedId = filter_var($sessionId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return ($validatedId !== false && $validatedId !== null) ? ['id' => (int)$validatedId] : null;
}

$user = bkUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'create') {
    if ($user === null) {
        bkJson(401, ['success' => false, 'message' => 'Please sign in first.']);
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)) {
        bkJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }

    $clientName   = trim((string)($_POST['client_name'] ?? ''));
    $clientEmail  = strtolower(trim((string)($_POST['client_email'] ?? '')));
    $clientPhone  = trim((string)($_POST['client_phone'] ?? ''));
    $packageName  = trim((string)($_POST['package_name'] ?? ''));
    $packageId    = filter_var($_POST['package_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $weddingDate  = trim((string)($_POST['wedding_date'] ?? ''));
    $guestCount   = filter_var($_POST['guest_count'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $specialReqs  = trim((string)($_POST['special_requests'] ?? ''));
    $items        = json_decode((string)($_POST['items'] ?? '[]'), true);

    if ($clientName === '' || $clientEmail === '' || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
        bkJson(422, ['success' => false, 'message' => 'Please enter a valid name and email.']);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $weddingDate);
    if (!$date || $date->format('Y-m-d') !== $weddingDate || $weddingDate < date('Y-m-d')) {
        bkJson(422, ['success' => false, 'message' => 'Choose a valid future wedding date.']);
    }
    if ($guestCount === false || $guestCount === null) {
        bkJson(422, ['success' => false, 'message' => 'Please enter a valid guest count.']);
    }
    if (!is_array($items)) {
        $items = [];
    }

    $bookingCode = 'IDA-' . strtoupper(bin2hex(random_bytes(4)));

    $itemPrices = [];

    /* ---------- Server-side price calculation (browser prices are never trusted) ---------- */
    $pdo = islaDatabase();
    $subtotal = 0.0;

    if ($packageId !== false && $packageId !== null) {
        $pkgStmt = $pdo->prepare('SELECT price FROM packages WHERE id = :id AND is_active = 1 LIMIT 1');
        $pkgStmt->execute(['id' => (int)$packageId]);
        $pkgRow = $pkgStmt->fetch();
        if ($pkgRow) {
            $subtotal += (float)$pkgRow['price'];
        }
    }

    if (is_array($items)) {
        $itemNames = array_map(static fn($it) => trim((string)($it['name'] ?? $it['item_name'] ?? '')), $items);
        $itemNames = array_filter($itemNames, static fn($n) => $n !== '');
        if ($itemNames) {
            $placeholders = implode(',', array_fill(0, count($itemNames), '?'));
            $itemStmt = $pdo->prepare(
                "SELECT name, price FROM services WHERE name IN ($placeholders) AND status = 'published' AND is_available = 1"
            );
            $itemStmt->execute($itemNames);
            foreach ($itemStmt->fetchAll() as $row) {
                $itemPrices[strtolower(trim((string)$row['name']))] = (float)$row['price'];
            }
            foreach ($items as $item) {
                $itemName = strtolower(trim((string)($item['name'] ?? $item['item_name'] ?? '')));
                if ($itemName === '' || !isset($itemPrices[$itemName])) {
                    continue;
                }
                $itemQty = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
                $subtotal += $itemPrices[$itemName] * $itemQty;
            }
        }
    }
    $totalAmount = $subtotal;

    $dateLock = null;
    try {
        ensureCalendarBlocksTable($pdo);
        $dateLock = bookingAcquireDateLock($pdo, $weddingDate);
        bookingAssertDateAvailable($pdo, $weddingDate);
        $pdo->beginTransaction();

        $insertBooking = $pdo->prepare(
            "INSERT INTO bookings
                (booking_code, user_id, client_name, client_email, client_phone,
                 package_id, package_name, wedding_date, guest_count,
                 special_requests, subtotal, total_amount, status)
             VALUES
                (:code, :user_id, :client_name, :client_email, :client_phone,
                 :package_id, :package_name, :wedding_date, :guest_count,
                 :special_requests, :subtotal, :total_amount, 'pending')"
        );
        $insertBooking->execute([
            'code'           => $bookingCode,
            'user_id'        => (int)$user['id'],
            'client_name'    => $clientName,
            'client_email'   => $clientEmail,
            'client_phone'   => $clientPhone,
            'package_id'     => $packageId !== false ? (int)$packageId : null,
            'package_name'   => $packageName,
            'wedding_date'   => $weddingDate,
            'guest_count'    => (int)$guestCount,
            'special_requests'=> $specialReqs,
            'subtotal'       => $subtotal,
            'total_amount'   => $totalAmount,
        ]);
        $bookingId = (int)$pdo->lastInsertId();

        foreach ($items as $item) {
            $itemName     = trim((string)($item['name'] ?? $item['item_name'] ?? ''));
            $itemCategory = trim((string)($item['category'] ?? ''));
            $itemQty      = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
            $itemKey      = strtolower($itemName);

            if ($itemName === '' || !isset($itemPrices[$itemKey])) {
                continue;
            }

            $itemPrice = $itemPrices[$itemKey];
            $itemTotal = $itemPrice * $itemQty;

            $insertItem = $pdo->prepare(
                "INSERT INTO booking_items
                    (booking_id, item_name, category, quantity, unit_price, line_total)
                 VALUES
                    (:booking_id, :item_name, :category, :quantity, :unit_price, :line_total)"
            );
            $insertItem->execute([
                'booking_id' => $bookingId,
                'item_name'  => $itemName,
                'category'   => $itemCategory,
                'quantity'   => (int)$itemQty,
                'unit_price' => $itemPrice,
                'line_total' => $itemTotal,
            ]);
        }

        $adminNotice = $pdo->prepare("INSERT INTO admin_notifications (title,body,type,booking_id,booking_code,link) VALUES ('New Booking Submitted',:body,'booking',:booking_id,:code,'../pages/Bookings_admin.php')");
        $adminNotice->execute(['body'=>$clientName.' submitted a wedding booking request.','booking_id'=>$bookingId,'code'=>$bookingCode]);
        $customerNotice = $pdo->prepare(
            "INSERT INTO notifications (user_id, title, body, type, link)
             VALUES (:user_id, :title, :body, 'booking', :link)"
        );
        $customerNotice->execute([
            'user_id' => (int)$user['id'],
            'title' => 'Booking request received · ' . $bookingCode,
            'body' => 'Your wedding booking request was received and is awaiting confirmation.',
            'link' => 'My_bookings.php#booking-' . $bookingId,
        ]);
        $pdo->prepare("INSERT INTO booking_status_events (booking_id,booking_code,user_id,actor_type,actor_id,old_status,new_status,event_type,details) VALUES (?,?,?,'customer',?,'','pending','created','Customer submitted booking')")
            ->execute([$bookingId,$bookingCode,(int)$user['id'],(int)$user['id']]);
        $pdo->commit();
        bookingReleaseDateLock($pdo, $dateLock);
        $dateLock = null;

        bkJson(200, [ 
            'success'    => true,
            'message'    => 'Your booking has been submitted successfully!',
            'booking'    => [
                'id'           => $bookingId,
                'booking_code' => $bookingCode,
                'status'       => 'pending',
                'total_amount' => $totalAmount,
            ],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        bookingReleaseDateLock($pdo, $dateLock);
        if ($error instanceof DomainException) bkJson(409, ['success' => false, 'message' => $error->getMessage()]);
        error_log('Isla De Amor booking create error: ' . $error->getMessage());
        bkJson(503, [
            'success' => false,
            'message' => 'Your booking could not be saved. Please try again.',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user === null) {
        bkJson(200, [
            'success'    => true,
            'message'    => 'Sign in to view your bookings.',
            'bookings'   => [],
            'signed_in'  => false,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    try {
        $pdo = islaDatabase();

        $verifiedExpression = paymentVerifiedSql('p', paymentRefundsAvailable($pdo));
        $unknownExpression = paymentUnknownSql('p');
        $stmt = $pdo->prepare(
            "SELECT id, booking_code, client_name, client_email, client_phone,
                    package_name, wedding_date, wedding_type, event_time,
                    venue_name, gown_name, suit_name, theme, guest_count,
                    special_requests, subtotal, total_amount, status, venue_address, extra_data,
                    customer_notes, admin_notes, created_at, updated_at,
                    (SELECT p.payment_method FROM payments p WHERE p.booking_id = bookings.id ORDER BY p.id DESC LIMIT 1) AS payment_method,
                    (SELECT p.status FROM payments p WHERE p.booking_id = bookings.id ORDER BY p.id DESC LIMIT 1) AS payment_status,
                    (SELECT COALESCE(SUM($verifiedExpression),0) FROM payments p WHERE p.booking_id = bookings.id) AS verified_total,
                    (SELECT COALESCE(SUM($unknownExpression),0) FROM payments p WHERE p.booking_id = bookings.id) AS unknown_count
             FROM bookings
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute(['user_id' => (int)$user['id']]);
        $bookings = $stmt->fetchAll();

        $itemsByBooking = [];
        if ($bookings) {
            $ids = array_map(static fn($row) => (int)$row['id'], $bookings);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $itemStmt = $pdo->prepare(
                "SELECT booking_id, service_id, item_name, category, quantity, unit_price, line_total
                 FROM booking_items
                 WHERE booking_id IN ($placeholders)
                 ORDER BY id"
            );
            $itemStmt->execute($ids);
            foreach ($itemStmt->fetchAll() as $item) {
                $itemsByBooking[(int)$item['booking_id']][] = [
                    'service_id' => $item['service_id'] !== null ? (int)$item['service_id'] : null,
                    'name'       => (string)$item['item_name'],
                    'category'   => (string)($item['category'] ?? ''),
                    'quantity'   => (int)$item['quantity'],
                    'unit_price' => (float)$item['unit_price'],
                    'line_total' => (float)$item['line_total'],
                    'freebies' => [],
                ];
            }
        }

        $payload = [];
        foreach ($bookings as $row) {
            $extra = json_decode((string)($row['extra_data'] ?? ''), true);
            $bookingDetails = is_array($extra['bookingDetails'] ?? null) ? $extra['bookingDetails'] : [];
            $serviceSnapshots = is_array($bookingDetails['selectedServices'] ?? null) ? $bookingDetails['selectedServices'] : [];
            $freebiesByService = [];
            foreach ($serviceSnapshots as $snapshot) {
                $freebiesByService[(string)($snapshot['id'] ?? '')] = $snapshot['freebies'] ?? [];
            }
            $bookingItems = $itemsByBooking[(int)$row['id']] ?? [];
            foreach ($bookingItems as &$bookingItem) {
                $itemId = (string)($bookingItem['service_id'] ?? '');
                if ($itemId !== '' && isset($freebiesByService[$itemId])) {
                    $bookingItem['freebies'] = $freebiesByService[$itemId];
                } elseif (($bookingItem['category'] ?? '') === 'packages') {
                    $bookingItem['freebies'] = $bookingDetails['weddingPackage']['freebies'] ?? [];
                }
            }
            unset($bookingItem);
            $verifiedTotal = (float)$row['verified_total'];
            $bookingTotal = (float)$row['total_amount'];
            $unknownPayments = (int)$row['unknown_count'] > 0;
            $bookingPaymentStatus = $unknownPayments || in_array($row['status'], ['cancelled', 'rejected'], true) ? 'Under review' :
                ($bookingTotal <= 0 ? 'No payment due' :
                ($verifiedTotal >= $bookingTotal ? 'Paid' : ($verifiedTotal > 0 ? 'Partially paid' : 'Pending verification')));
            $payload[] = [
                'id'               => (int)$row['id'],
                'bookingId'        => (string)$row['booking_code'],
                'bookingCode'      => (string)$row['booking_code'],
                'clientName'       => (string)$row['client_name'],
                'email'            => (string)$row['client_email'],
                'userEmail'        => (string)$row['client_email'],
                'phone'            => (string)($row['client_phone'] ?? ''),
                'package'          => (string)($row['package_name'] ?? ''),
                'packageName'      => (string)($row['package_name'] ?? ''),
                'weddingDate'      => (string)($row['wedding_date'] ?? ''),
                'weddingType'      => (string)($row['wedding_type'] ?? ''),
                'eventTime'        => (string)($row['event_time'] ?? ''),
                'venue'            => (string)($row['venue_name'] ?? ''),
                'gown'             => (string)($row['gown_name'] ?? ''),
                'suit'             => (string)($row['suit_name'] ?? ''),
                'theme'            => (string)($row['theme'] ?? ''),
                'weddingTheme'     => (string)($row['theme'] ?? ''),
                'location'         => (string)($row['venue_address'] ?? ''),
                'bookingDetails'   => $bookingDetails,
                'foodPackages' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['foodPackages'] ?? [])),
                'otherServices' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['additionalWeddingServices'] ?? [])),
                'honeymoonExperience' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['honeymoonExperience'] ?? [])),
                'romanticExtras' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['specialRomanticExtras'] ?? [])),
                'packageFreebies' => $bookingDetails['weddingPackage']['freebies'] ?? [],
                'exclusiveFreebies' => $bookingDetails['exclusiveWeddingFreebies'] ?? [],
                'loveStory' => (string)($bookingDetails['loveStory'] ?? ''),
                'loveMeter' => (int)($bookingDetails['yourLoveMeter'] ?? 0),
                'estimatedWeddingInvestment' => (float)($bookingDetails['estimatedWeddingInvestment'] ?? $row['total_amount']),
                'guests'           => (int)$row['guest_count'],
                'guestCount'       => (int)$row['guest_count'],
                'specialRequests'  => (string)($row['special_requests'] ?? ''),
                'subtotal'         => (float)$row['subtotal'],
                'total'            => (float)$row['total_amount'],
                'status'           => (string)$row['status'],
                'paymentMethod'    => (string)($row['payment_method'] ?? ''),
                'paymentStatus'    => (string)($row['payment_status'] ?? 'not recorded'),
                'bookingPaymentStatus' => $bookingPaymentStatus,
                'verifiedPaymentTotal' => $verifiedTotal,
                'paymentBalance' => $unknownPayments || in_array($row['status'], ['cancelled', 'rejected'], true) ? null : max(0, round($bookingTotal - $verifiedTotal, 2)),
                'customerNotes'    => (string)($row['customer_notes'] ?? ''),
                'adminNotes'       => (string)($row['admin_notes'] ?? ''),
                'createdAt'        => (string)$row['created_at'],
                'updatedAt'        => (string)$row['updated_at'],
                'items'            => $bookingItems,
            ];
        }

        bkJson(200, [
            'success'    => true,
            'message'    => 'Bookings loaded.',
            'bookings'   => $payload,
            'signed_in'  => true,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        error_log('Isla De Amor bookings read error: ' . $error->getMessage());
        bkJson(503, [
            'success' => false,
            'message' => 'Your bookings could not be loaded. Please try again.',
        ]);
    }
}

/* ------------------------------------------------------------
   POST — customer cancellation request
------------------------------------------------------------ */
if ($user === null) {
    bkJson(401, ['success' => false, 'message' => 'Please sign in first.']);
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!is_string($sessionToken) || $sessionToken === ''
    || !is_string($requestToken) || $requestToken === ''
    || !hash_equals($sessionToken, $requestToken)) {
    bkJson(419, [
        'success' => false,
        'message' => 'Your session has expired. Please refresh the page and try again.',
    ]);
}

$action = (string)($_POST['action'] ?? '');

try {
    $pdo = islaDatabase();

    if ($action === 'cancel') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'CANCEL') { bkJson(422, ['success'=>false,'message'=>'Cancellation confirmation is required.']); }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            bkJson(422, ['success' => false, 'message' => 'Invalid booking.']);
        }

        /* Only the owner may cancel a booking that is pending or confirmed. */
        $beforeStmt=$pdo->prepare("SELECT booking_code,client_name,status FROM bookings WHERE id=? AND user_id=? LIMIT 1");
        $beforeStmt->execute([(int)$id,(int)$user['id']]);$beforeBooking=$beforeStmt->fetch(PDO::FETCH_ASSOC);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "UPDATE bookings
             SET status = 'cancelled'
             WHERE id = :id AND user_id = :user_id AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute(['id' => (int)$id, 'user_id' => (int)$user['id']]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            bkJson(409, [
                'success' => false,
                'message' => 'Only pending or confirmed bookings can be cancelled. If you need help, please contact us.',
            ]);
        }

        $bookingRow=$beforeBooking;
        if($bookingRow){
            $pdo->prepare("INSERT INTO booking_status_events (booking_id,booking_code,user_id,actor_type,actor_id,old_status,new_status,event_type,details) VALUES (?,?,?,'customer',?,?,'cancelled','customer_cancelled','Customer cancelled booking')")
                ->execute([(int)$id,$bookingRow['booking_code'],(int)$user['id'],(int)$user['id'],$bookingRow['status']]);
            $pdo->prepare("INSERT INTO admin_notifications (title,body,type,booking_id,booking_code,link) VALUES ('Customer Cancelled a Booking',:body,'booking',:booking_id,:code,'../pages/Bookings_admin.php')")
                ->execute(['body'=>$bookingRow['client_name'].' cancelled booking '.$bookingRow['booking_code'].'.','booking_id'=>(int)$id,'code'=>$bookingRow['booking_code']]);
            $pdo->prepare(
                "INSERT INTO notifications (user_id, title, body, type, link)
                 VALUES (:user_id, :title, :body, 'booking', :link)"
            )->execute([
                'user_id' => (int)$user['id'],
                'title' => 'Booking cancellation confirmed · ' . $bookingRow['booking_code'],
                'body' => 'Your booking was cancelled at your request.',
                'link' => 'My_bookings.php#booking-' . (int)$id,
            ]);
        }
        $pdo->commit();
        bkJson(200, ['success'=>true,'message'=>'Your booking has been cancelled.','data'=>['status'=>'cancelled']]);
    }

    bkJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Isla De Amor bookings write error: ' . $error->getMessage());
    bkJson(503, [
        'success' => false,
        'message' => 'Your booking could not be updated. Please try again.',
    ]);
}
