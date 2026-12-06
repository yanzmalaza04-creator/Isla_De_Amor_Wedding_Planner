<?php

declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — ADMIN BOOKINGS API
   File: api/admin_bookings.php

   GET  ?list=1        -> every booking from MySQL
   POST action=create -> create a pending booking and audit event
   POST action=status  -> confirm / cancel / complete / reject
   POST action=payment_status -> update payment state
   POST action=delete  -> remove a booking (and its items)
============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/booking_availability.php';
require_once __DIR__ . '/booking_email.php';
require_once __DIR__ . '/payment_accounting.php';

function abJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* administrators authenticate into $_SESSION['admin'] */
function abAdmin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || empty($admin['id'])) {
        return null;
    }
    $role = strtolower((string)($admin['role'] ?? ''));
    if (!in_array($role, ['owner', 'admin', 'staff'], true)) {
        return null;
    }
    return $admin;
}

$admin = abAdmin();

if ($admin === null) {
    abJson(401, [
        'success' => false,
        'message' => 'Administrator authentication required.',
    ]);
}

$allowedStatuses = ['pending', 'confirmed', 'rejected', 'cancelled', 'completed'];
$dateLock = null;

try {
    $pdo = islaDatabase();

    if ($admin['role'] === 'staff') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') abJson(403, ['success'=>false, 'message'=>'Staff may only view bookings.']);
        require_once dirname(__DIR__) . '/config/admin.php';
        $rows = admin_staff_bookings($pdo, (int)($_GET['page'] ?? 1));
        abJson(200, ['success'=>true, 'bookings'=>array_slice($rows,0,25), 'has_more'=>count($rows)>25, 'csrf_token'=>$_SESSION['csrf_token']]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $emailStatusSql = bookingEmailSchemaAvailable($pdo)
            ? "(SELECT j.status FROM booking_email_jobs j WHERE j.booking_id=b.id AND j.kind='confirmation' ORDER BY j.id DESC LIMIT 1)"
            : 'NULL';
        $stmt = $pdo->query(
            "SELECT b.id, b.booking_code, b.client_name, b.client_email, b.client_phone,
                    b.wedding_date, b.wedding_type, b.event_time, b.venue_name,
                    b.gown_name, b.suit_name, b.theme, b.guest_count,
                    b.special_requests, b.admin_notes, b.total_amount, b.status, b.venue_address, b.extra_data,
                    b.created_at, COALESCE(p.name, b.package_name) AS package_name,
                    (SELECT pay.payment_method FROM payments pay WHERE pay.booking_id = b.id ORDER BY pay.id DESC LIMIT 1) AS payment_method,
                    (SELECT pay.status FROM payments pay WHERE pay.booking_id = b.id ORDER BY pay.id DESC LIMIT 1) AS payment_status,
                    (SELECT pay.reference_code FROM payments pay WHERE pay.booking_id = b.id ORDER BY pay.id DESC LIMIT 1) AS payment_reference,
                    $emailStatusSql AS confirmation_email_status
             FROM bookings b
             LEFT JOIN packages p ON p.id = b.package_id
             ORDER BY b.created_at DESC, b.id DESC"
        );

        $bookings = [];
        $rows = $stmt->fetchAll();
        $itemsByBooking = [];
        if ($rows) {
            $itemRows = $pdo->query("SELECT booking_id, service_id, item_name, category, unit_price, quantity, line_total
                FROM booking_items ORDER BY booking_id, id");
            foreach ($itemRows as $item) $itemsByBooking[(int)$item['booking_id']][] = $item;
        }
        foreach ($rows as $row) {
            $items = [];
            foreach ($itemsByBooking[(int)$row['id']] ?? [] as $item) {
                $items[] = [
                    'service_id' => $item['service_id'] !== null ? (int)$item['service_id'] : null,
                    'name'     => (string)$item['item_name'],
                    'category' => (string)$item['category'],
                    'price'    => (float)$item['unit_price'],
                    'quantity' => (int)$item['quantity'],
                    'total'    => (float)$item['line_total'],
                    'freebies' => [],
                ];
            }

            $extra = json_decode((string)($row['extra_data'] ?? ''), true);
            $bookingDetails = is_array($extra['bookingDetails'] ?? null) ? $extra['bookingDetails'] : [];
            $serviceSnapshots = is_array($bookingDetails['selectedServices'] ?? null) ? $bookingDetails['selectedServices'] : [];
            $freebiesByService = [];
            foreach ($serviceSnapshots as $snapshot) {
                $freebiesByService[(string)($snapshot['id'] ?? '')] = $snapshot['freebies'] ?? [];
            }
            foreach ($items as &$bookingItem) {
                $snapshotId = (string)($bookingItem['service_id'] ?? '');
                if ($snapshotId !== '' && isset($freebiesByService[$snapshotId])) {
                    $bookingItem['freebies'] = $freebiesByService[$snapshotId];
                } elseif (($bookingItem['category'] ?? '') === 'packages') {
                    $bookingItem['freebies'] = $bookingDetails['weddingPackage']['freebies'] ?? [];
                }
            }
            unset($bookingItem);

            $bookings[] = [
                'id'          => (int)$row['id'],
                'code'        => (string)$row['booking_code'],
                'clientName'  => (string)$row['client_name'],
                'email'       => (string)$row['client_email'],
                'phone'       => (string)($row['client_phone'] ?? ''),
                'package'     => (string)($row['package_name'] ?? ''),
                'weddingDate' => (string)($row['wedding_date'] ?? ''),
                'weddingType' => (string)($row['wedding_type'] ?? ''),
                'eventTime'   => (string)($row['event_time'] ?? ''),
                'venue'       => (string)($row['venue_name'] ?? ''),
                'gown'        => (string)($row['gown_name'] ?? ''),
                'suit'        => (string)($row['suit_name'] ?? ''),
                'theme'       => (string)($row['theme'] ?? ''),
                'weddingTheme' => (string)($row['theme'] ?? ''),
                'location'    => (string)($row['venue_address'] ?? ''),
                'bookingDetails' => $bookingDetails,
                'foodPackages' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['foodPackages'] ?? [])),
                'otherServices' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['additionalWeddingServices'] ?? [])),
                'honeymoonExperience' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['honeymoonExperience'] ?? [])),
                'romanticExtras' => array_values(array_map(static fn($v) => (string)($v['name'] ?? ''), $bookingDetails['specialRomanticExtras'] ?? [])),
                'packageFreebies' => $bookingDetails['weddingPackage']['freebies'] ?? [],
                'exclusiveFreebies' => $bookingDetails['exclusiveWeddingFreebies'] ?? [],
                'loveStory' => (string)($bookingDetails['loveStory'] ?? ''),
                'loveMeter' => (int)($bookingDetails['yourLoveMeter'] ?? 0),
                'estimatedWeddingInvestment' => (float)($bookingDetails['estimatedWeddingInvestment'] ?? $row['total_amount']),
                'guests'      => (int)$row['guest_count'],
                'notes'       => (string)($row['special_requests'] ?? ''),
                'adminNotes'  => (string)($row['admin_notes'] ?? ''),
                'total'       => (float)$row['total_amount'],
                'status'      => ucfirst((string)$row['status']),
                'paymentMethod' => (string)($row['payment_method'] ?? 'Not selected'),
                'paymentStatus' => (string)($row['payment_status'] ?? 'not recorded'),
                'paymentReference' => (string)($row['payment_reference'] ?? ''),
                'confirmationEmailStatus' => (string)($row['confirmation_email_status'] ?? 'not queued'),
                'createdAt'   => (string)$row['created_at'],
                'items'       => $items,
            ];
        }

        abJson(200, [
            'success'    => true,
            'message'    => 'Bookings loaded.',
            'bookings'   => $bookings,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    /* ---- POST ---- */
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (
        !is_string($sessionToken) || $sessionToken === ''
        || !is_string($requestToken) || $requestToken === ''
        || !hash_equals($sessionToken, $requestToken)
    ) {
        abJson(419, [
            'success' => false,
            'message' => 'Your session has expired. Please refresh the page and try again.',
        ]);
    }

    $action = (string)($_POST['action'] ?? '');
    $bookingId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'create') {
        $clientName = trim((string)($_POST['client_name'] ?? ''));
        $clientEmail = strtolower(trim((string)($_POST['client_email'] ?? '')));
        $clientPhone = trim((string)($_POST['client_phone'] ?? ''));
        $packageName = trim((string)($_POST['package_name'] ?? ''));
        $weddingType = trim((string)($_POST['wedding_type'] ?? ''));
        $weddingDateInput = trim((string)($_POST['wedding_date'] ?? ''));
        $guestCount = filter_var(
            $_POST['guest_count'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );
        $amountInput = trim((string)($_POST['total_amount'] ?? ''));
        $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));

        if (
            $clientName === '' || strlen($clientName) > 150
            || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL) || strlen($clientEmail) > 190
        ) {
            abJson(422, ['success' => false, 'message' => 'Enter a valid client name and email address.']);
        }
        if (strlen($clientPhone) > 40 || strlen($packageName) > 180 || strlen($weddingType) > 100) {
            abJson(422, ['success' => false, 'message' => 'One or more booking fields are too long.']);
        }
        if ($guestCount === false) {
            abJson(422, ['success' => false, 'message' => 'Guest count must be between 1 and 65,535.']);
        }
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amountInput)) {
            abJson(422, ['success' => false, 'message' => 'Enter a valid total amount with no more than two decimal places.']);
        }
        [$amountWhole, $amountFraction] = array_pad(explode('.', $amountInput, 2), 2, '');
        $amount = (ltrim($amountWhole, '0') ?: '0') . '.' . str_pad($amountFraction, 2, '0');

        $weddingDate = null;
        if ($weddingDateInput !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $weddingDateInput);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                !$date || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $date->format('Y-m-d') !== $weddingDateInput
            ) {
                abJson(422, ['success' => false, 'message' => 'Enter a valid wedding date.']);
            }
            $weddingDate = $date->format('Y-m-d');
        }

        $adminNotesLength = function_exists('mb_strlen')
            ? mb_strlen($adminNotes, 'UTF-8')
            : strlen($adminNotes);
        if ($adminNotesLength > 5000) {
            abJson(422, ['success' => false, 'message' => 'Admin notes cannot exceed 5,000 characters.']);
        }

        $userLookup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $userLookup->execute([$clientEmail]);
        $userId = $userLookup->fetchColumn();
        $userId = $userId !== false ? (int)$userId : null;
        $bookingCode = 'IDA-' . strtoupper(bin2hex(random_bytes(5)));

        try {
            if ($weddingDate !== null) {
                ensureCalendarBlocksTable($pdo);
                $dateLock = bookingAcquireDateLock($pdo, $weddingDate);
                bookingAssertDateAvailable($pdo, $weddingDate);
            }
            $pdo->beginTransaction();
            $insert = $pdo->prepare(
                "INSERT INTO bookings
                    (booking_code, user_id, client_name, client_email, client_phone,
                     package_name, wedding_date, wedding_type, guest_count,
                     admin_notes, subtotal, total_amount, status)
                 VALUES
                    (:booking_code, :user_id, :client_name, :client_email, :client_phone,
                     :package_name, :wedding_date, :wedding_type, :guest_count,
                     :admin_notes, :subtotal, :total_amount, 'pending')"
            );
            $insert->execute([
                'booking_code' => $bookingCode,
                'user_id' => $userId,
                'client_name' => $clientName,
                'client_email' => $clientEmail,
                'client_phone' => $clientPhone !== '' ? $clientPhone : null,
                'package_name' => $packageName !== '' ? $packageName : null,
                'wedding_date' => $weddingDate,
                'wedding_type' => $weddingType !== '' ? $weddingType : null,
                'guest_count' => (int)$guestCount,
                'admin_notes' => $adminNotes !== '' ? $adminNotes : null,
                'subtotal' => $amount,
                'total_amount' => $amount,
            ]);
            $newBookingId = (int)$pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO booking_status_events
                    (booking_id, booking_code, user_id, actor_type, actor_id,
                     old_status, new_status, event_type, details)
                 VALUES (?, ?, ?, 'admin', ?, NULL, 'pending', 'admin_created', ?)"
            )->execute([
                $newBookingId,
                $bookingCode,
                $userId,
                (int)$admin['id'],
                'Booking created by an administrator.',
            ]);

            if ($userId !== null) {
                $pdo->prepare(
                    "INSERT INTO notifications (user_id, title, body, type, link, is_read)
                     VALUES (?, ?, ?, 'booking', ?, 0)"
                )->execute([
                    $userId,
                    'Wedding booking created · ' . $bookingCode,
                    'A wedding booking has been added to your account.',
                    'My_bookings.php#booking-' . $newBookingId,
                ]);
            }

            $pdo->commit();
            bookingReleaseDateLock($pdo, $dateLock);
            $dateLock = null;
        } catch (Throwable $txError) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $txError;
        }

        abJson(201, [
            'success' => true,
            'message' => 'Booking added successfully.',
            'data' => ['id' => $newBookingId, 'code' => $bookingCode],
        ]);
    }

    if ($bookingId === false || $bookingId === null) {
        abJson(422, ['success' => false, 'message' => 'A valid booking is required.']);
    }

    if ($action === 'status') {
        $status = strtolower(trim((string)($_POST['status'] ?? '')));
        if (strtolower((string)$status) === 'cancelled' && trim((string)($_POST['confirm_word'] ?? '')) !== 'CANCEL') abJson(422, ['success' => false, 'message' => 'Cancellation confirmation is required.']);
        if (!in_array($status, $allowedStatuses, true)) {
            abJson(422, ['success' => false, 'message' => 'That booking status is not valid.']);
        }

        $bookingStmt = $pdo->prepare('SELECT wedding_date FROM bookings WHERE id=? LIMIT 1');
        $bookingStmt->execute([(int)$bookingId]);
        $bookingDate = $bookingStmt->fetchColumn();
        if ($bookingDate === false) abJson(404, ['success' => false, 'message' => 'That booking no longer exists.']);
        if ($bookingDate !== null) {
            ensureCalendarBlocksTable($pdo);
            $dateLock = bookingAcquireDateLock($pdo, (string)$bookingDate);
        }
        $pdo->beginTransaction();
        try {
            $bookingStmt = $pdo->prepare('SELECT id,user_id,booking_code,status,client_name,wedding_date FROM bookings WHERE id=? LIMIT 1 FOR UPDATE');
            $bookingStmt->execute([(int)$bookingId]);
            $bookingRow = $bookingStmt->fetch(PDO::FETCH_ASSOC);
            if (!$bookingRow) {
                $pdo->rollBack();
                bookingReleaseDateLock($pdo, $dateLock);
                $dateLock = null;
                abJson(404, ['success' => false, 'message' => 'That booking no longer exists.']);
            }
            if ($bookingRow['wedding_date'] !== $bookingDate) {
                throw new DomainException('The booking date changed. Refresh and try again.');
            }
            $oldStatus = (string)$bookingRow['status'];
            if ($oldStatus === $status) {
                $pdo->commit();
                bookingReleaseDateLock($pdo, $dateLock);
                $dateLock = null;
                abJson(200, ['success' => true, 'message' => 'Booking already has this status.', 'data' => ['id' => (int)$bookingId, 'status' => ucfirst($status)]]);
            }
            if ($bookingDate !== null && in_array($oldStatus, ['cancelled', 'rejected'], true)
                && !in_array($status, ['cancelled', 'rejected'], true)) {
                bookingAssertDateAvailable($pdo, (string)$bookingDate, (int)$bookingId);
            }
            $stmt = $pdo->prepare('UPDATE bookings SET status=? WHERE id=?');
            $stmt->execute([$status, (int)$bookingId]);
            $pdo->prepare("INSERT INTO booking_status_events (booking_id,booking_code,user_id,actor_type,actor_id,old_status,new_status,event_type,details) VALUES (?,?,?,'admin',?,?,?,'status_changed',?)")
                ->execute([(int)$bookingId, $bookingRow['booking_code'], $bookingRow['user_id'], (int)$admin['id'], $oldStatus, $status, 'Admin changed status from ' . $oldStatus . ' to ' . $status]);
            $emailJobId = $status === 'confirmed' ? queueBookingConfirmation($pdo, (int)$bookingId, (int)$pdo->lastInsertId()) : null;
            if (!empty($bookingRow['user_id'])) {
                $labels = ['confirmed' => 'Your wedding booking has been confirmed by Isla De Amor Wedding Planner.', 'rejected' => 'Your wedding booking request has been rejected by the administrator.', 'cancelled' => 'Your wedding booking has been cancelled by the administrator.', 'completed' => 'Your wedding booking is marked completed.', 'pending' => 'Your booking is awaiting confirmation.'];
                $pdo->prepare('INSERT INTO notifications (user_id,title,body,type,link,is_read) VALUES (?,?,?,?,?,0)')
                    ->execute([(int)$bookingRow['user_id'], 'Booking ' . strtoupper($status) . ' · ' . $bookingRow['booking_code'], $labels[$status] ?? 'Your booking status was updated.', 'booking', 'My_bookings.php#booking-' . (int)$bookingId]);
            }
            if (in_array($status, ['confirmed', 'cancelled'], true)) {
                $title = $status === 'confirmed' ? 'Booking Confirmed' : 'Booking Cancelled';
                $body = $bookingRow['client_name'] . ' · ' . $bookingRow['booking_code']
                    . ' was changed from ' . $oldStatus . ' to ' . $status . '.';
                $pdo->prepare(
                    "INSERT INTO admin_notifications (title, body, type, booking_id, booking_code, link)
                     VALUES (:title, :body, 'booking', :booking_id, :booking_code, '../pages/Bookings_admin.php')"
                )->execute([
                    'title' => $title,
                    'body' => $body,
                    'booking_id' => (int)$bookingId,
                    'booking_code' => $bookingRow['booking_code'],
                ]);
            }
            $pdo->commit();
            bookingReleaseDateLock($pdo, $dateLock);
            $dateLock = null;
        } catch (Throwable $txError) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $txError;
        }

        $emailStatus = null;
        if ($emailJobId !== null) {
            try { $emailStatus = deliverBookingEmail($pdo, $emailJobId); }
            catch (Throwable $error) { error_log('Confirmation email remains queued.'); $emailStatus = 'queued'; }
        }
        abJson(200, [
            'success' => true,
            'message' => 'Booking status updated to ' . ucfirst($status) . '.',
            'emailStatus' => $emailStatus,
            'data'    => ['id' => (int)$bookingId, 'status' => ucfirst($status)],
        ]);
    }

    if ($action === 'payment_status') {
        $paymentStatus = $_POST['payment_status'] ?? '';
        if (!is_string($paymentStatus)) abJson(422, ['success' => false, 'message' => 'That payment status is not valid.']);
        $paymentStatus = strtolower(trim($paymentStatus));
        $allowedPaymentStatuses = ['pending', 'paid', 'failed', 'refunded'];
        if (!in_array($paymentStatus, $allowedPaymentStatuses, true)) {
            abJson(422, ['success' => false, 'message' => 'That payment status is not valid.']);
        }

        $paymentExists = $pdo->prepare(
            'SELECT id FROM payments WHERE booking_id = :booking_id ORDER BY id DESC LIMIT 1'
        );
        $paymentExists->execute(['booking_id' => (int)$bookingId]);
        $paymentId = $paymentExists->fetchColumn();

        if (!$paymentId) {
            abJson(404, ['success' => false, 'message' => 'No payment record exists for this booking.']);
        }

        paymentChangeStatus($pdo, (int)$paymentId, $paymentStatus);

        abJson(200, [
            'success' => true,
            'message' => 'Payment status updated to ' . ucfirst($paymentStatus) . '.',
            'data' => ['id' => (int)$bookingId, 'paymentStatus' => $paymentStatus],
        ]);
    }

    if ($action === 'delete') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'DELETE') abJson(422, ['success' => false, 'message' => 'Deletion confirmation is required.']);
        $bookingStmt = $pdo->prepare('SELECT user_id,booking_code,client_name,status FROM bookings WHERE id=? LIMIT 1');
        $bookingStmt->execute([(int)$bookingId]);
        $bookingRow = $bookingStmt->fetch(PDO::FETCH_ASSOC);
        if (!$bookingRow) abJson(404, ['success' => false, 'message' => 'That booking no longer exists.']);
        $pdo->beginTransaction();
        try {
            if (!empty($bookingRow['user_id'])) $pdo->prepare("INSERT INTO notifications (user_id,title,body,type,link,is_read) VALUES (?,?,?,?,NULL,0)")->execute([(int)$bookingRow['user_id'], 'Booking Deleted · ' . $bookingRow['booking_code'], 'Your booking was removed by the administrator. Please contact us if you need assistance.', 'booking']);
            $pdo->prepare("INSERT INTO booking_status_events (booking_id,booking_code,user_id,actor_type,actor_id,old_status,new_status,event_type,details) VALUES (?,?,?,'admin',?,?,NULL,'deleted','Admin permanently deleted booking')")
                ->execute([(int)$bookingId, $bookingRow['booking_code'], $bookingRow['user_id'], (int)$admin['id'], $bookingRow['status']]);
            $pdo->prepare("INSERT INTO admin_notifications (title,body,type,booking_id,booking_code,link) VALUES ('Booking Deleted',:body,'booking',NULL,:code,'../pages/Bookings_admin.php')")
                ->execute(['body' => 'Booking ' . $bookingRow['booking_code'] . ' was deleted by admin.', 'code' => $bookingRow['booking_code']]);
            $pdo->prepare("DELETE FROM booking_items WHERE booking_id = :id")
                ->execute(['id' => (int)$bookingId]);
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
            $stmt->execute(['id' => (int)$bookingId]);
            $deleted = $stmt->rowCount();
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }

        if ($deleted === 0) {
            abJson(404, ['success' => false, 'message' => 'That booking no longer exists.']);
        }

        abJson(200, ['success' => true, 'message' => 'Booking deleted.']);
    }

    abJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    if (isset($pdo) && $pdo instanceof PDO) bookingReleaseDateLock($pdo, $dateLock);
    if ($error instanceof InvalidArgumentException) abJson(422, ['success' => false, 'message' => $error->getMessage()]);
    if ($error instanceof OutOfBoundsException) abJson(404, ['success' => false, 'message' => $error->getMessage()]);
    if ($error instanceof DomainException) abJson(409, ['success' => false, 'message' => $error->getMessage()]);
    if ($error instanceof BookingEmailSetupException) abJson(503, ['success' => false, 'message' => $error->getMessage()]);
    error_log('Isla De Amor admin bookings error: ' . $error->getMessage());
    abJson(503, [
        'success' => false,
        'message' => 'The booking request could not be completed. Please try again.',
    ]);
}
