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
require_once __DIR__ . '/booking_completion.php';
require_once __DIR__ . '/package_inclusions.php';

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
    if (!is_array($items) || !array_is_list($items) || count($items) > 200) {
        bkJson(422, ['success' => false, 'message' => 'Please review the selected services.']);
    }

    $bookingCode = 'IDA-' . strtoupper(bin2hex(random_bytes(4)));
    $pdo = islaDatabase();
    $subtotal = 0.0;
    $lines = [];
    $quantities = [];
    foreach ($items as $item) {
        $name = is_array($item) ? ($item['name'] ?? $item['item_name'] ?? '') : '';
        $qty = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
        $key = is_string($name) ? strtolower(trim($name)) : '';
        if ($key === '' || !$qty || isset($quantities[$key])) {
            bkJson(422, ['success' => false, 'message' => 'Choose each service once and enter a valid quantity.']);
        }
        $quantities[$key] = $qty;
    }
    if ($quantities || !empty($_POST['package_id'])) {
        $catalog = $pdo->query("SELECT id,name,category,price FROM services WHERE status = 'published' AND is_available = 1")->fetchAll();
        $included = [];
        if (!empty($_POST['package_id'])) {
            $pkg = $pdo->prepare('SELECT name,price,inclusions FROM packages WHERE id = ? AND is_active = 1');
            $pkg->execute([$packageId ?: 0]);
            if (!($row = $pkg->fetch())) bkJson(422, ['success' => false, 'message' => 'This package is unavailable.']);
            $packageName = $row['name'];
            $subtotal = (float)$row['price'];
            $lines[] = [null, $packageName, 'packages', 1, $subtotal, $subtotal];
            $included = array_flip(packageIncludedServiceIds($row['inclusions'], $catalog));
        }
        foreach ($catalog as $row) {
            $key = strtolower(trim($row['name']));
            $covered = isset($included[(int)$row['id']]);
            if (!$covered && !isset($quantities[$key])) continue;
            $qty = $quantities[$key] ?? 1;
            if ($covered && $qty !== 1) bkJson(422, ['success' => false, 'message' => 'A package includes one of each listed service.']);
            $price = $covered ? 0.0 : (float)$row['price'];
            $lines[] = [(int)$row['id'], $row['name'], $row['category'], $qty, $price, $qty * $price];
            $subtotal += $qty * $price;
            unset($quantities[$key]);
        }
        if ($quantities) bkJson(422, ['success' => false, 'message' => 'A selected service is no longer available.']);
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

        $insertItem = $pdo->prepare('INSERT INTO booking_items
            (booking_id, service_id, item_name, category, quantity, unit_price, line_total)
            VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($lines as $line) $insertItem->execute(array_merge([$bookingId], $line));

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
        bookingCompletePastDuePaid($pdo);

        $verifiedExpression = paymentVerifiedSql('p', paymentRefundsAvailable($pdo));
        $unknownExpression = paymentUnknownSql('p');
        $stmt = $pdo->prepare(
            "SELECT id, package_id, booking_code, client_name, client_email, client_phone,
                    package_name, wedding_date, wedding_type, event_time,
                    venue_name, gown_name, suit_name, theme, guest_count,
                    special_requests, subtotal, total_amount, status, venue_address, extra_data,
                    customer_notes, created_at, updated_at,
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
                "SELECT bi.booking_id, bi.service_id, bi.item_name, bi.category,
                        bi.quantity, bi.unit_price, bi.line_total,
                        COALESCE(NULLIF(s.image_path, ''), NULLIF(p.image_path, '')) AS image_path
                 FROM booking_items bi
                 LEFT JOIN services s ON s.id = bi.service_id
                 LEFT JOIN bookings item_booking ON item_booking.id = bi.booking_id
                 LEFT JOIN packages p ON bi.category = 'packages' AND p.id = item_booking.package_id
                 WHERE booking_id IN ($placeholders)
                 ORDER BY bi.id"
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
                    'image'      => (string)($item['image_path'] ?? ''),
                    'freebies' => [],
                ];
            }
        }

        $packageCatalogById = [];
        $packageIds = array_values(array_unique(array_filter(
            array_map(static fn($row) => (int)($row['package_id'] ?? 0), $bookings),
            static fn($id) => $id > 0
        )));
        if ($packageIds) {
            $packagePlaceholders = implode(',', array_fill(0, count($packageIds), '?'));
            $packageStmt = $pdo->prepare(
                "SELECT p.id, p.image_path,
                        (SELECT s.extra_data
                         FROM services s
                         WHERE s.category = 'packages'
                           AND s.status = 'published'
                           AND (
                               s.service_key = CONCAT('pkg-', p.package_code)
                               OR s.service_key = p.package_code
                               OR s.name = p.name
                           )
                         ORDER BY CASE
                             WHEN s.service_key = CONCAT('pkg-', p.package_code) THEN 0
                             WHEN s.service_key = p.package_code THEN 1
                             ELSE 2
                         END, s.id
                         LIMIT 1) AS extra_data
                 FROM packages p
                 WHERE p.id IN ($packagePlaceholders)"
            );
            $packageStmt->execute($packageIds);
            foreach ($packageStmt->fetchAll(PDO::FETCH_ASSOC) as $packageRow) {
                $packageCatalogById[(int)$packageRow['id']] = $packageRow;
            }
        }

        $normalizeImageName = static function (string $name): string {
            $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
            $name = str_replace('&', ' and ', $name);
            return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? '');
        };
        $resolveImagePath = static function (mixed $path): string {
            if (!is_string($path)) return '';
            $path = str_replace('\\', '/', ltrim(trim($path), '/'));
            if ($path === '' || in_array('..', explode('/', $path), true) || !is_file(app_path($path))) return '';
            return url($path);
        };
        $fallbackInclusionImage = static function (string $name) use ($resolveImagePath): string {
            $rules = [
                ['/firework|celebration|romantic/', 'images/nuptials.jpg'],
                ['/bouquet|boutonniere|flower|floral/', 'images/decoration_styling2.jpg'],
                ['/flower girl|gown|bridal|bride|dress/', 'images/garden_ceremony_gown.jpg'],
                ['/groom|suit|boys?|tuxedo|bow tie|formal attire/', 'images/classic_black_suit.jpg'],
                ['/garden|venue|estate|ceremony|lawn|reception/', 'images/garden_estate.jpg'],
                ['/photo|photography|videography|video/', 'images/photography_videography.jpg'],
                ['/coordination|coordinator|planning|planner/', 'images/on_the_day_coordination1.jpg'],
                ['/decor|decoration|styling|setup/', 'images/decoration_styling.jpg'],
                ['/catering|buffet|food|meal|dining|cuisine/', 'images/premium_buffet.jpg'],
                ['/cake|dessert/', 'images/premium_buffet1.jpg'],
                ['/hair|hairstyle/', 'images/classic_bridal_gown3.jpg'],
                ['/shoe|accessor|jewelry|filipino/', 'images/classic_filipino_set.jpg'],
            ];
            foreach ($rules as [$pattern, $path]) {
                if (preg_match($pattern, strtolower($name)) === 1) {
                    $imageUrl = $resolveImagePath($path);
                    if ($imageUrl !== '') return $imageUrl;
                }
            }
            return $resolveImagePath('images/services.jpg');
        };

        $payload = [];
        foreach ($bookings as $row) {
            $extra = json_decode((string)($row['extra_data'] ?? ''), true);
            $bookingDetails = is_array($extra['bookingDetails'] ?? null) ? $extra['bookingDetails'] : [];
            $serviceSnapshots = is_array($bookingDetails['selectedServices'] ?? null) ? $bookingDetails['selectedServices'] : [];
            $serviceImagesByName = [];
            foreach ($serviceSnapshots as $snapshot) {
                if (!is_array($snapshot) || !is_string($snapshot['name'] ?? null)) continue;
                $image = $resolveImagePath($snapshot['image'] ?? '');
                $nameKey = $normalizeImageName($snapshot['name']);
                if ($image !== '' && $nameKey !== '') {
                    $serviceImagesByName[$nameKey] = $image;
                }
            }
            $packageCatalog = $packageCatalogById[(int)($row['package_id'] ?? 0)] ?? [];
            $packageImage = $resolveImagePath($packageCatalog['image_path'] ?? '');
            $packageExtraData = json_decode((string)($packageCatalog['extra_data'] ?? ''), true);
            $inclusionImages = is_array($packageExtraData['inclusion_images'] ?? null)
                ? $packageExtraData['inclusion_images']
                : [];
            $packageImagesByName = [];
            foreach ($inclusionImages as $inclusionName => $imagePath) {
                if (!is_string($inclusionName)) continue;
                $nameKey = $normalizeImageName($inclusionName);
                $image = $resolveImagePath($imagePath);
                if ($nameKey !== '' && $image !== '') {
                    $packageImagesByName[$nameKey] = $image;
                }
            }
            $packageFreebies = is_array($bookingDetails['weddingPackage']['freebies'] ?? null)
                ? array_values(array_filter($bookingDetails['weddingPackage']['freebies'], 'is_string'))
                : [];
            $packageFreebieItems = array_map(static function (string $name) use ($normalizeImageName, $packageImagesByName, $serviceImagesByName, $fallbackInclusionImage): array {
                $nameKey = $normalizeImageName($name);
                return [
                    'name' => $name,
                    'image' => $packageImagesByName[$nameKey]
                        ?? $serviceImagesByName[$nameKey]
                        ?? $fallbackInclusionImage($name),
                ];
            }, $packageFreebies);
            $freebiesByService = [];
            foreach ($serviceSnapshots as $snapshot) {
                $freebiesByService[(string)($snapshot['id'] ?? '')] = $snapshot['freebies'] ?? [];
            }
            $bookingItems = $itemsByBooking[(int)$row['id']] ?? [];
            foreach ($bookingItems as &$bookingItem) {
                $itemId = (string)($bookingItem['service_id'] ?? '');
                $itemNameKey = $normalizeImageName((string)($bookingItem['name'] ?? ''));
                $bookingItem['image'] = $resolveImagePath($bookingItem['image'] ?? '')
                    ?: ($serviceImagesByName[$itemNameKey] ?? '');
                if ($bookingItem['image'] === '' && ($bookingItem['category'] ?? '') === 'packages') {
                    $bookingItem['image'] = $packageImage;
                }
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
            $depositAmount = paymentDepositAmount((string)$row['total_amount']);
            $depositTotal = $depositAmount !== null ? (float)$depositAmount : 0.0;
            $bookingPaymentStatus = $unknownPayments || in_array($row['status'], ['cancelled', 'rejected'], true) ? 'Under review' :
                ($bookingTotal <= 0 ? 'No payment due' :
                ($verifiedTotal >= $bookingTotal ? 'Paid' : ($verifiedTotal > 0 ? 'Partially paid' : 'Pending verification')));
            $reservationPaymentStatus = $unknownPayments || in_array($row['status'], ['cancelled', 'rejected'], true)
                ? 'Under review'
                : ($bookingTotal <= 0
                    ? 'No payment due'
                    : ($verifiedTotal >= $bookingTotal
                        ? 'Fully paid'
                        : ($verifiedTotal >= $depositTotal
                            ? 'Ready to reserve'
                            : ($row['status'] === 'confirmed' ? '50% deposit due' : 'Awaiting booking confirmation'))));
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
                'packageImage'     => $packageImage,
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
                'packageFreebies' => $packageFreebies,
                'packageFreebieItems' => $packageFreebieItems,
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
                'reservationPaymentStatus' => $reservationPaymentStatus,
                'depositAmount' => $depositAmount,
                'verifiedPaymentTotal' => $verifiedTotal,
                'paymentBalance' => $unknownPayments || in_array($row['status'], ['cancelled', 'rejected'], true) ? null : max(0, round($bookingTotal - $verifiedTotal, 2)),
                'customerNotes'    => (string)($row['customer_notes'] ?? ''),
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
    bookingCompletePastDuePaid($pdo);

    if ($action === 'cancel') {
        require_once __DIR__ . '/booking_email.php';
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
        $emailJobId = null;
        $emailStatus = null;
        if($bookingRow){
            $pdo->prepare("INSERT INTO booking_status_events (booking_id,booking_code,user_id,actor_type,actor_id,old_status,new_status,event_type,details) VALUES (?,?,?,'customer',?,?,'cancelled','customer_cancelled','Customer cancelled booking')")
                ->execute([(int)$id,$bookingRow['booking_code'],(int)$user['id'],(int)$user['id'],$bookingRow['status']]);
            $statusEventId = (int)$pdo->lastInsertId();
            try {
                $emailJobId = queueBookingCancellation($pdo, (int)$id, $statusEventId);
            } catch (BookingEmailSetupException $error) {
                $emailStatus = 'not_configured';
                error_log('Customer cancelled booking, but cancellation email setup is incomplete.');
            }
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
        if ($emailJobId !== null) {
            try {
                $emailStatus = deliverBookingEmail($pdo, $emailJobId);
            } catch (Throwable $error) {
                error_log('Customer cancellation email remains queued.');
                $emailStatus = 'queued';
            }
        }
        $message = 'Your booking has been cancelled.';
        if ($emailStatus === 'queued') $message .= ' The email notice is queued for retry.';
        elseif ($emailStatus === 'not_configured') $message .= ' An email notice is unavailable until the latest booking email migration is applied.';
        elseif ($emailStatus === 'mail_not_configured') $message .= ' The email notice was not sent because SMTP is not configured on the server.';
        bkJson(200, [
            'success'=>true,
            'message'=>$message,
            'emailStatus'=>$emailStatus,
            'data'=>['status'=>'cancelled'],
        ]);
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
