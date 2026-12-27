<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once dirname(__DIR__, 2) . '/api/database.php';
require_once dirname(__DIR__, 2) . '/api/calendar_blocks_store.php';
require_once dirname(__DIR__, 2) . '/api/package_inclusions.php';
require_once dirname(__DIR__, 2) . '/api/payment_accounting.php';
$bookingCsrfToken = $_SESSION['csrf_token'];
if (empty($_SESSION['booking_submission_token'])) {
    $_SESSION['booking_submission_token'] = bin2hex(random_bytes(32));
}
$bookingSubmissionToken = (string)$_SESSION['booking_submission_token'];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $receiptPath = null;
    $bookingCommitted = false;
    $reply = static function (int $status, array $payload) use (&$receiptPath, &$bookingCommitted): void {
        if ($status >= 400 && !$bookingCommitted && $receiptPath !== null) {
            $receiptFile = dirname(__DIR__, 2) . '/' . ltrim($receiptPath, '/');
            if (is_file($receiptFile) && !@unlink($receiptFile)) {
                error_log('Unable to remove orphaned booking receipt: ' . $receiptPath);
            }
            $receiptPath = null;
        }
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    };
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrf) || !hash_equals($bookingCsrfToken, $csrf)) {
        $reply(403, ['success' => false, 'message' => 'Your session expired. Reload the page and try again.']);
    }
    // Accept both session formats used by the customer authentication flow.
    // Some existing sessions may contain user.id without the legacy user_id key.
    $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
    $userId = filter_var($sessionUserId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false || $userId === null) {
        $reply(401, ['success' => false, 'message' => 'Please sign in again before placing your booking.']);
    }
    // Keep both keys synchronized for the rest of the booking workflow.
    $_SESSION['user_id'] = (int) $userId;
    $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    $isMultipart = stripos($contentType, 'multipart/form-data') !== false;
    if ($isMultipart) {
        $input = $_POST;
        foreach (['serviceIds', 'otherServices', 'honeymoonExperience', 'romanticExtras', 'selectedServiceDetails', 'exclusiveFreebies', 'packageFreebies'] as $jsonField) {
            if (isset($input[$jsonField]) && is_string($input[$jsonField])) {
                $decoded = json_decode($input[$jsonField], true);
                $input[$jsonField] = is_array($decoded) ? $decoded : [];
            }
        }
    } else {
        $input = json_decode((string)file_get_contents('php://input'), true);
    }
    if (!is_array($input)) {
        $reply(400, ['success' => false, 'message' => 'Invalid booking data.']);
    }
    $submissionToken = (string)($input['bookingSubmissionToken'] ?? '');
    $sessionSubmissionToken = (string)($_SESSION['booking_submission_token'] ?? '');
    if ($submissionToken === '' || $sessionSubmissionToken === '' || !hash_equals($sessionSubmissionToken, $submissionToken)) {
        $reply(409, ['success' => false, 'message' => 'This booking form has already been submitted or expired. Refresh the page before submitting again.']);
    }
    try {
        $pdo = islaDatabase();
        ensureCalendarBlocksTable($pdo);
        $userQuery = $pdo->prepare("SELECT id, email FROM users WHERE id = :id AND status IN ('active', 'vip') LIMIT 1");
        $userQuery->execute(['id' => $userId]);
        $user = $userQuery->fetch();
        if (!$user) {
            $reply(401, ['success' => false, 'message' => 'Your account is inactive or no longer available.']);
        }

        $paymentMethod = trim((string)($input['paymentMethod'] ?? ''));
        $allowedPaymentMethods = ['GCash', 'Bank Transfer', 'Cash / On-site'];
        if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
            $reply(422, ['success' => false, 'message' => 'Please choose a valid payment method.']);
        }

        $paymentReference = trim((string)($input['paymentReference'] ?? ''));
        if (strlen($paymentReference) > 120) { $paymentReference = substr($paymentReference, 0, 120); }
        $receiptRequired = in_array($paymentMethod, ['GCash', 'Bank Transfer'], true);
        if (isset($_FILES['paymentReceipt']) && is_array($_FILES['paymentReceipt']) && (int)($_FILES['paymentReceipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['paymentReceipt'];
            $err = (int)($file['error'] ?? UPLOAD_ERR_OK);
            if ($err !== UPLOAD_ERR_OK) { $reply(422, ['success' => false, 'message' => 'The payment receipt could not be uploaded. Please try again.']); }
            $size = (int)($file['size'] ?? 0);
            if ($size <= 0 || $size > 5 * 1024 * 1024) { $reply(422, ['success' => false, 'message' => 'Receipt must be a JPG, PNG, or WEBP image up to 5 MB.']); }
            $tmp = (string)($file['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $tmp !== '' ? (string)$finfo->file($tmp) : '';
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime])) { $reply(422, ['success' => false, 'message' => 'Receipt must be a JPG, PNG, or WEBP image.']); }
            $dir = dirname(__DIR__, 2) . '/uploads/payments';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            $name = 'receipt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
            if (!@move_uploaded_file($tmp, $dir . '/' . $name)) { $reply(500, ['success' => false, 'message' => 'Could not save the receipt image. Please try again.']); }
            $receiptPath = 'uploads/payments/' . $name;
        }
        $paymentCols = $pdo->query("SHOW COLUMNS FROM payments")->fetchAll(PDO::FETCH_COLUMN);
        $hasRef = in_array('reference_code', $paymentCols, true);
        $hasReceipt = in_array('receipt_path', $paymentCols, true);
        if ($receiptPath !== null && !$hasReceipt) {
            $reply(503, ['success' => false, 'message' => 'Receipt storage is not available right now. Please try again later or contact the administrator.']);
        }

        $clientName = trim((string)($input['clientName'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $phone = trim((string)($input['phone'] ?? ''));
        $weddingDate = trim((string)($input['weddingDate'] ?? ''));
        $weddingType = trim((string)($input['weddingType'] ?? ''));
        $theme = trim((string)($input['weddingTheme'] ?? ''));
        $guestCount = filter_var(
            $input['guests'] ?? $input['guestCount'] ?? $input['guest_count'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100000]]
        );
        if (
            $clientName === '' || (function_exists('mb_strlen') ? mb_strlen($clientName) : strlen($clientName)) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190
            || (function_exists('mb_strlen') ? mb_strlen($phone) : strlen($phone)) > 40 || $guestCount === false || $guestCount === null
        ) {
            $reply(422, ['success' => false, 'message' => 'Enter valid client details and guest count.']);
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $weddingDate);
        if (!$date || $date->format('Y-m-d') !== $weddingDate || $weddingDate < date('Y-m-d')) {
            $reply(422, ['success' => false, 'message' => 'Choose a valid future wedding date.']);
        }

        $parseOptionalId = static function (string $key) use ($input): ?int {
            $value = $input[$key] ?? null;
            if ($value === null || $value === '') {
                return null;
            }
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new InvalidArgumentException('A selected service ID is invalid.');
            }
            return (int)$id;
        };
        $venueId = null;
        $gownId = null;
        $suitId = null;
        $packageServiceId = null;
        try {
            $venueId = $parseOptionalId('venueId');
            $gownId = $parseOptionalId('gownId');
            $suitId = $parseOptionalId('suitId');
            $packageServiceId = $parseOptionalId('packageServiceId');
        } catch (InvalidArgumentException $error) {
            $reply(422, ['success' => false, 'message' => $error->getMessage()]);
        }
        $itemIds = $input['serviceIds'] ?? [];
        if (!is_array($itemIds) || count($itemIds) > 50) {
            $reply(422, ['success' => false, 'message' => 'Invalid selected service list.']);
        }
        $selectedIds = [];
        foreach (array_merge([$venueId, $gownId, $suitId], $itemIds) as $selectedId) {
            if ($selectedId === null || $selectedId === '') {
                continue;
            }
            $validatedId = filter_var($selectedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($validatedId === false) {
                $reply(422, ['success' => false, 'message' => 'A selected service ID is invalid.']);
            }
            $selectedIds[] = (int)$validatedId;
        }
        $selectedIds = array_values(array_unique($selectedIds));
        if (!$selectedIds && $packageServiceId === null) {
            $reply(422, ['success' => false, 'message' => 'Select a wedding package or at least one service.']);
        }
        // Serialize same-day submissions so two customers cannot reserve the
        // same date at the same time. The advisory lock lasts through commit.
        $dateLock = $pdo->prepare('SELECT GET_LOCK(:lock_name, 5)');
        $dateLock->execute(['lock_name' => 'ida_wedding_' . $weddingDate]);
        if ((int)$dateLock->fetchColumn() !== 1) {
            $reply(409, ['success' => false, 'message' => 'That date is being booked right now. Please try another date.']);
        }
        $blockedDate = $pdo->prepare('SELECT reason FROM wedding_date_blocks WHERE wedding_date = :date LIMIT 1');
        $blockedDate->execute(['date' => $weddingDate]);
        if ($blockedDate->fetchColumn() !== false) {
            $reply(409, ['success' => false, 'message' => 'That date is unavailable. Please select another wedding date.']);
        }
        $dateCheck = $pdo->prepare("SELECT id FROM bookings WHERE wedding_date = :date AND status NOT IN ('cancelled','rejected') LIMIT 1");
        $dateCheck->execute(['date' => $weddingDate]);
        if ($dateCheck->fetchColumn()) {
            $reply(409, ['success' => false, 'message' => 'That wedding date is already reserved. Please choose another available date.']);
        }
        $pdo->beginTransaction();
        /* The package cards post packages.id (the packages table), not a
           services row. Validate it against packages and add its price to
           the server-side total — the browser's price is never trusted. */
        $packageId = null;
        $packageRow = null;
        if ($packageServiceId !== null) {
            $packageQuery = $pdo->prepare(
                'SELECT id, name, price, inclusions FROM packages WHERE id = :id AND is_active = 1 LIMIT 1'
            );
            $packageQuery->execute(['id' => (int)$packageServiceId]);
            $packageRow = $packageQuery->fetch();
            if (!$packageRow) {
                $pdo->rollBack();
                $reply(409, ['success' => false, 'message' => 'The selected wedding package is unavailable.']);
            }
            $packageId = (int)$packageRow['id'];
        } elseif (!empty($input['packageName'])) {
            $packageQuery = $pdo->prepare(
                'SELECT id, name, price, inclusions FROM packages WHERE name = :name AND is_active = 1 LIMIT 1'
            );
            $packageQuery->execute(['name' => trim((string)$input['packageName'])]);
            $packageRow = $packageQuery->fetch();
            if ($packageRow) {
                $packageId = (int)$packageRow['id'];
            }
        }
        // Derive included items from the active catalog, never from browser prices or claims.
        $includedIds = [];
        if ($packageRow !== null) {
            $catalogQuery = $pdo->query("SELECT id, name, category FROM services WHERE status = 'published' AND is_available = 1");
            $includedIds = packageIncludedServiceIds($packageRow['inclusions'] ?? '', $catalogQuery->fetchAll());
            $selectedIds = array_values(array_unique(array_merge($selectedIds, $includedIds)));
        }
        $includedIdSet = array_fill_keys($includedIds, true);
        $servicesById = [];
        if ($selectedIds) {
            $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
            $serviceQuery = $pdo->prepare(
                "SELECT id, name, category, price, image_path, freebies, extra_data FROM services
                 WHERE id IN ($placeholders) AND status = 'published' AND is_available = 1
                 FOR UPDATE"
            );
            $serviceQuery->execute($selectedIds);
            foreach ($serviceQuery->fetchAll() as $row) {
                $servicesById[(int)$row['id']] = $row;
            }
            if (count($servicesById) !== count($selectedIds)) {
                $pdo->rollBack();
                $reply(409, ['success' => false, 'message' => 'A selected service is no longer available. Refresh the page and choose again.']);
            }
        }
        $categoryChecks = [
            ['id' => $venueId, 'expected' => 'venues'],
            ['id' => $gownId, 'expected' => 'gowns'],
            ['id' => $suitId, 'expected' => 'suits'],
        ];
        foreach ($categoryChecks as $checkItem) {
            $selectedId = $checkItem['id'];
            $expectedCategory = $checkItem['expected'];
            if (
                $selectedId !== null && $selectedId !== ''
                && ($servicesById[(int)$selectedId]['category'] ?? null) !== $expectedCategory
            ) {
                $pdo->rollBack();
                $reply(422, ['success' => false, 'message' => 'A selected service does not match its category.']);
            }
        }
        foreach ($itemIds as $itemId) {
            $itemId = filter_var($itemId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $itemCategory = $itemId !== false ? (string)($servicesById[(int)$itemId]['category'] ?? '') : '';
            // Checkbox-selected items may use any published catalog category.
            // The dedicated venue/gown/suit selectors and package table remain separate.
            if ($itemId === false || $itemCategory === '' || in_array($itemCategory, ['venues', 'gowns', 'suits', 'packages'], true)) {
                $pdo->rollBack();
                $reply(422, ['success' => false, 'message' => 'A selected service is invalid or unavailable. Please refresh the catalog and try again.']);
            }
        }

        $getName = static fn(?int $id): ?string => ($id !== null && isset($servicesById[$id]))
            ? $servicesById[$id]['name']
            : null;
        $venueName = $getName($venueId) ?? (trim((string)($input['venue'] ?? '')) ?: null);
        $gownName = $getName($gownId) ?? (trim((string)($input['gown'] ?? '')) ?: null);
        $suitName = $getName($suitId) ?? (trim((string)($input['suit'] ?? '')) ?: null);
        $parseFitSize = static function (string $key, array $allowedSizes) use ($input, $reply): ?string {
            $value = $input[$key] ?? '';
            if (!is_scalar($value)) {
                $reply(422, ['success' => false, 'message' => 'Choose a valid clothing size.']);
            }
            $value = trim((string)$value);
            if ($value === '') {
                return null;
            }
            if (!in_array($value, $allowedSizes, true)) {
                $reply(422, ['success' => false, 'message' => 'Choose a valid clothing size.']);
            }
            return $value;
        };
        $parseFitMeasurement = static function (string $key, string $label, float $minimum, float $maximum) use ($input, $reply): ?float {
            $value = $input[$key] ?? '';
            if ($value === null || $value === '') {
                return null;
            }
            if (!is_scalar($value) || !is_numeric($value)) {
                $reply(422, ['success' => false, 'message' => 'Enter a valid ' . $label . '.']);
            }
            $value = (float)$value;
            if ($value < $minimum || $value > $maximum) {
                $reply(422, ['success' => false, 'message' => 'Enter a valid ' . $label . '.']);
            }
            return round($value, 1);
        };
        $gownFit = [
            'serviceId' => $gownId,
            'size' => $parseFitSize('gownSize', ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'custom']),
            'heightCm' => $parseFitMeasurement('gownHeightCm', 'gown height between 80 and 250 cm', 80, 250),
            'weightKg' => $parseFitMeasurement('gownWeightKg', 'gown weight between 10 and 350 kg', 10, 350),
        ];
        $suitFit = [
            'serviceId' => $suitId,
            'size' => $parseFitSize('suitSize', ['XS', 'S', 'M', 'L', 'XL', 'XXL']),
            'heightCm' => $parseFitMeasurement('suitHeightCm', 'suit height between 80 and 250 cm', 80, 250),
            'weightKg' => $parseFitMeasurement('suitWeightKg', 'suit weight between 10 and 350 kg', 10, 350),
        ];
        foreach ([
            [$gownId, $gownFit['size'], 'gown'],
            [$suitId, $suitFit['size'], 'suit'],
        ] as [$serviceId, $size, $label]) {
            if ($serviceId === null || $size === null || !isset($servicesById[$serviceId])) {
                continue;
            }
            $outfitExtra = json_decode((string)($servicesById[$serviceId]['extra_data'] ?? ''), true);
            $availableSizes = is_array($outfitExtra) && is_array($outfitExtra['fitting_sizes'] ?? null)
                ? array_values(array_filter($outfitExtra['fitting_sizes'], static fn($value): bool => is_string($value)))
                : [];
            if ($availableSizes && !in_array($size, $availableSizes, true)) {
                $reply(422, ['success' => false, 'message' => 'The selected ' . $label . ' is not available in that size.']);
            }
        }
        $total = 0.0;
        foreach ($servicesById as $row) {
            if (!isset($includedIdSet[(int)$row['id']])) $total += (float)$row['price'];
        }
        if ($packageRow !== null) {
            $total += (float)$packageRow['price'];
        }
        $location = trim((string)($input['location'] ?? ''));
        $loveStory = trim((string)($input['loveStory'] ?? ''));
        $specialNotes = trim((string)($input['notes'] ?? ''));
        $eventTime = trim((string)($input['eventTime'] ?? ''));
        if ($eventTime !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $eventTime)) {
            $eventTime = '';
        }
        $requests = array_filter([
            $location !== '' ? 'Preferred location: ' . $location : '',
            $loveStory !== '' ? 'Love story: ' . $loveStory : '',
            $specialNotes !== '' ? 'Special requests: ' . $specialNotes : '',
        ]);

        $decodeFreebies = static function ($value): array {
            $decoded = json_decode((string)$value, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(static fn($v) => trim((string)$v), $decoded), static fn($v) => $v !== ''));
            }
            return array_values(array_filter(array_map('trim', preg_split('/[\r\n,|]+/', (string)$value) ?: []), static fn($v) => $v !== ''));
        };
        $selectedServiceSnapshots = [];
        foreach ($servicesById as $serviceId => $service) {
            $selectedServiceSnapshots[] = [
                'id' => (int)$serviceId,
                'name' => (string)$service['name'],
                'category' => (string)$service['category'],
                'price' => isset($includedIdSet[(int)$serviceId]) ? 0.0 : (float)$service['price'],
                'image' => (string)($service['image_path'] ?? ''),
                'packageIncluded' => isset($includedIdSet[(int)$serviceId]),
                'freebies' => $decodeFreebies($service['freebies'] ?? ''),
            ];
        }
        $packageFreebies = $packageRow ? $decodeFreebies($packageRow['inclusions'] ?? '') : [];
        $exclusiveFreebies = [];
        try {
            $freebieStmt = $pdo->prepare("SELECT content_value FROM homepage_content WHERE content_key = 'freebies_items' LIMIT 1");
            $freebieStmt->execute();
            $exclusiveFreebies = $decodeFreebies($freebieStmt->fetchColumn() ?: '');
        } catch (Throwable $freebieError) {
            error_log('Isla De Amor exclusive freebies snapshot notice: ' . $freebieError->getMessage());
        }
        $selectedCategories = array_values(array_unique(array_map(static fn($row) => (string)$row['category'], $selectedServiceSnapshots)));
        // Preserve every selected catalog category (including admin-created categories)
        // in the immutable booking snapshot for both customer and admin views.
        $servicesByCategory = [];
        foreach ($selectedServiceSnapshots as $snapshot) {
            $categoryKey = (string)($snapshot['category'] ?? 'services');
            $servicesByCategory[$categoryKey][] = $snapshot;
        }
        $loveMeterSections = [
            $packageRow !== null,
            $clientName !== '',
            $weddingDate !== '',
            $theme !== '' && $theme !== 'Not selected',
            $venueName !== null && $venueName !== '',
            $gownName !== null && $gownName !== '',
            $suitName !== null && $suitName !== '',
            in_array('food', $selectedCategories, true),
            (bool)array_intersect(['services', 'add_ons', 'additional_services'], $selectedCategories),
            in_array('honeymoon_experience', $selectedCategories, true),
            in_array('romantic_extras', $selectedCategories, true),
            $loveStory !== '',
            $paymentMethod !== '',
        ];
        $loveMeter = (int)round((count(array_filter($loveMeterSections)) / count($loveMeterSections)) * 100);
        $bookingDetails = [
            'clientInformation' => ['name' => $clientName, 'email' => $email, 'phone' => $phone],
            'weddingDetails' => ['date' => $weddingDate, 'type' => $weddingType, 'time' => $eventTime, 'guests' => (int)$guestCount, 'location' => $location],
            'weddingTheme' => $theme,
            'weddingPackage' => $packageRow ? ['name' => (string)$packageRow['name'], 'price' => (float)$packageRow['price'], 'freebies' => $packageFreebies] : null,
            'weddingVenue' => $venueName,
            'weddingGown' => $gownName,
            'weddingGownFit' => $gownFit,
            'groomSuit' => $suitName,
            'groomSuitFit' => $suitFit,
            'foodPackages' => array_values(array_filter($selectedServiceSnapshots, static fn($row) => $row['category'] === 'food')),
            'additionalWeddingServices' => array_values(array_filter($selectedServiceSnapshots, static fn($row) => in_array($row['category'], ['services', 'add_ons', 'additional_services'], true))),
            'honeymoonExperience' => array_values(array_filter($selectedServiceSnapshots, static fn($row) => $row['category'] === 'honeymoon_experience')),
            'specialRomanticExtras' => array_values(array_filter($selectedServiceSnapshots, static fn($row) => $row['category'] === 'romantic_extras')),
            'selectedServices' => $selectedServiceSnapshots,
            'servicesByCategory' => $servicesByCategory,
            'exclusiveWeddingFreebies' => $exclusiveFreebies,
            'loveStory' => $loveStory,
            'yourLoveMeter' => $loveMeter,
            'estimatedWeddingInvestment' => round($total, 2),
            'preferredPaymentMethod' => $paymentMethod,
            'specialRequests' => $specialNotes,
        ];
        $bookingExtraData = json_encode(['bookingDetails' => $bookingDetails], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $bookingCode = 'IDA-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $insertBooking = $pdo->prepare(
            'INSERT INTO bookings
                (booking_code, user_id, client_name, client_email, client_phone, wedding_date, wedding_type, event_time,
                 guest_count, package_id, package_name, venue_name, gown_name, suit_name, theme, venue_address,
                 special_requests, subtotal, total_amount, extra_data)
             VALUES
                (:booking_code, :user_id, :client_name, :client_email, :client_phone, :wedding_date, :wedding_type, :event_time,
                 :guest_count, :package_id, :package_name, :venue_name, :gown_name, :suit_name, :theme, :venue_address,
                 :special_requests, :subtotal, :total_amount, :extra_data)'
        );
        $insertBooking->execute([
            'booking_code' => $bookingCode,
            'user_id' => $user['id'],
            'client_name' => $clientName,
            'client_email' => $email,
            'client_phone' => $phone !== '' ? $phone : null,
            'wedding_date' => $weddingDate,
            'wedding_type' => $weddingType !== '' ? (function_exists('mb_substr') ? mb_substr($weddingType, 0, 100) : substr($weddingType, 0, 100)) : null,
            // The INSERT statement includes :event_time. Bind it explicitly;
            // an empty optional time is stored as SQL NULL (not an invalid TIME string).
            'event_time' => $eventTime !== '' ? $eventTime : null,
            'guest_count' => $guestCount,
            'package_id' => $packageId,
            'package_name' => $packageRow !== null ? $packageRow['name'] : null,
            'venue_name' => $venueName,
            'gown_name' => $gownName,
            'suit_name' => $suitName,
            'theme' => $theme !== '' ? (function_exists('mb_substr') ? mb_substr($theme, 0, 120) : substr($theme, 0, 120)) : null,
            'venue_address' => $location !== '' ? $location : null,
            'special_requests' => $requests ? implode("\n", $requests) : null,
            'subtotal' => number_format($total, 2, '.', ''),
            'total_amount' => number_format($total, 2, '.', ''),
            'extra_data' => $bookingExtraData,
        ]);
        $bookingId = (int)$pdo->lastInsertId();
        $insertItem = $pdo->prepare(
            'INSERT INTO booking_items (booking_id, service_id, item_name, category, unit_price, quantity, line_total)
             VALUES (:booking_id, :service_id, :item_name, :category, :unit_price, 1, :line_total)'
        );
        foreach ($servicesById as $serviceId => $service) {
            $price = number_format(isset($includedIdSet[(int)$serviceId]) ? 0.0 : (float)$service['price'], 2, '.', '');
            $insertItem->execute([
                'booking_id' => $bookingId,
                'service_id' => $serviceId,
                'item_name' => $service['name'],
                'category' => $service['category'],
                'unit_price' => $price,
                'line_total' => $price,
            ]);
        }
        /* the chosen wedding package is a line item too, so the admin sees
           exactly what the customer paid for */
        if ($packageRow !== null) {
            $packagePrice = number_format((float)$packageRow['price'], 2, '.', '');
            $packageItemName = (string)$packageRow['name'];
            $packageNameLength = function_exists('mb_strlen') ? mb_strlen($packageItemName) : strlen($packageItemName);
            if (!preg_match('/\bpackage\s*$/i', $packageItemName) && $packageNameLength <= 172) {
                $packageItemName .= ' Package';
            }
            $insertItem->execute([
                'booking_id' => $bookingId,
                'service_id' => null,
                'item_name' => $packageItemName,
                'category' => 'packages',
                'unit_price' => $packagePrice,
                'line_total' => $packagePrice,
            ]);
        }
        // GCash/bank submissions represent a 50% deposit awaiting manual verification.
        // Cash/on-site remains a full-balance payment recorded as pending.
        $paymentAmount = number_format($total, 2, '.', '');
        if ($receiptRequired) {
            $paymentAmount = paymentDepositAmount($paymentAmount);
            if ($paymentAmount === null) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $reply(422, ['success' => false, 'message' => 'The booking total must be greater than zero to calculate the required deposit.']);
            }
        }
        $paymentNotes = $receiptPath !== null
            ? 'Customer submitted 50% deposit proof; awaiting admin verification. No online payment was processed.'
            : ($receiptRequired
                ? 'Customer booking payment. 50% deposit due after booking confirmation. No online payment was processed.'
                : 'Customer booking payment. Payment due after booking confirmation. No online payment was processed.');
        if ($paymentReference !== '') {
            $paymentNotes .= ' Customer reference: ' . $paymentReference;
        }
        if ($receiptPath !== null) {
            $paymentNotes .= ' Receipt uploaded.';
        }
        $payCols = ['booking_id', 'amount', 'payment_method', 'status', 'notes'];
        $payVals = [':booking_id', ':amount', ':payment_method', "'pending'", ':notes'];
        $payParams = [
            'booking_id' => $bookingId,
            'amount' => $paymentAmount,
            'payment_method' => $paymentMethod,
            'notes' => $paymentNotes,
        ];
        if ($hasRef) {
            $payCols[] = 'reference_code';
            $payVals[] = ':reference_code';
            $payParams['reference_code'] = ($paymentReference !== '' ? $paymentReference : null);
        }
        if ($hasReceipt) {
            if ($receiptPath !== null && trim((string)$receiptPath) === '') {
                $reply(503, ['success' => false, 'message' => 'Receipt storage is not available right now. Please try again later or contact the administrator.']);
            }
            $payCols[] = 'receipt_path';
            $payVals[] = ':receipt_path';
            $payParams['receipt_path'] = $receiptPath;
        } elseif ($receiptPath !== null) {
            $reply(503, ['success' => false, 'message' => 'Receipt storage is not available right now. Please try again later or contact the administrator.']);
        }
        $paymentInsert = $pdo->prepare("INSERT INTO payments (" . implode(',', $payCols) . ") VALUES (" . implode(',', $payVals) . ")");
        $paymentInsert->execute($payParams);

        $pdo->prepare(
            "INSERT INTO booking_status_events
                (booking_id, booking_code, user_id, actor_type, actor_id, old_status, new_status, event_type, details)
             VALUES (?, ?, ?, 'customer', ?, '', 'pending', 'created', 'Customer submitted booking')"
        )->execute([$bookingId, $bookingCode, (int)$userId, (int)$userId]);

        $pdo->prepare(
            "INSERT INTO admin_notifications (title, body, type, booking_id, booking_code, link)
             VALUES ('New Booking Submitted', :body, 'booking', :booking_id, :booking_code, '../pages/Bookings_admin.php')"
        )->execute([
            'body' => $clientName . ' submitted a wedding booking request.',
            'booking_id' => $bookingId,
            'booking_code' => $bookingCode,
        ]);
        $pdo->prepare(
            "INSERT INTO notifications (user_id, title, body, type, link)
             VALUES (:user_id, :title, :body, 'booking', :link)"
        )->execute([
            'user_id' => (int)$userId,
            'title' => 'Booking request received · ' . $bookingCode,
            'body' => 'Your wedding booking request was received and is awaiting confirmation.',
            'link' => 'My_bookings.php#booking-' . $bookingId,
        ]);

        $pdo->commit();
        $bookingCommitted = true;
        $_SESSION['booking_submission_token'] = bin2hex(random_bytes(32));
        $reply(201, [
            'success' => true,
            'bookingSubmissionToken' => $_SESSION['booking_submission_token'],
            'bookingId' => $bookingId,
            'total' => number_format($total, 2, '.', ''),
            'paymentMethod' => $paymentMethod,
            'paymentStatus' => 'pending',
            'loveMeter' => $loveMeter,
        ]);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Isla De Amor booking submission error: ' . $error->getMessage());
        $reply(503, ['success' => false, 'message' => 'Your booking could not be saved. Please try again later.']);
    }
}

$bookingPackages = [];
$bookingServiceCatalog = [];
$bookingCategoryLabels = [];
$bookingCatalogError = false;
$bookingContent = [
    'booking_hero_image' => 'images/book_now.jpg',
    'booking_theme_title' => 'Choose Your Wedding Theme',
    'booking_theme_options' => "Garden Romance\nTropical Beach\nRoyal Luxury\nModern Elegant",
    'freebies_title' => 'Exclusive Wedding Freebies',
    'freebies_description' => 'Beautiful complimentary surprises for your special celebration.',
    'freebies_items' => "Free Wedding Cake\nBridal Car Service\nFloral Entrance Styling\nFirst Dance Music\nWedding Photo Prints\nRomantic Welcome Setup",
    'inspiration_eyebrow' => 'Wedding Inspiration',
    'featured_title' => 'Beautiful Moments Begin Here',
    'inspiration_description' => 'Get inspired by romantic island wedding ideas.',
];
try {
    $contentStmt = islaDatabase()->query('SELECT content_key, content_value FROM homepage_content');
    foreach ($contentStmt->fetchAll() as $contentRow) {
        if (array_key_exists($contentRow['content_key'], $bookingContent)) {
            $bookingContent[$contentRow['content_key']] = (string)$contentRow['content_value'];
        }
    }
} catch (Throwable $contentError) {
    error_log('Isla De Amor booking content notice: ' . $contentError->getMessage());
}
$bookingHeroPath = trim((string)$bookingContent['booking_hero_image']);
$bookingHeroImage = preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i', $bookingHeroPath)
    && is_file(app_path($bookingHeroPath))
        ? url($bookingHeroPath)
        : url('images/book_now.jpg');
$bookingThemeOptions = array_values(array_filter(array_map('trim', preg_split('/[\r\n,|]+/', $bookingContent['booking_theme_options']) ?: [])));
if (!$bookingThemeOptions) {
    $bookingThemeOptions = ['Garden Romance', 'Tropical Beach', 'Royal Luxury', 'Modern Elegant'];
}
$bookingFreebies = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,|]+/', $bookingContent['freebies_items']) ?: []))));

try {
    $serviceStatement = islaDatabase()->query(
        "SELECT id, service_key, name, description, category, price, image_path, freebies, icon, extra_data
         FROM services
         WHERE status = 'published' AND is_available = 1
         ORDER BY sort_order, name, id"
    );
    $bookingServiceCatalog = $serviceStatement->fetchAll();
    $bookingCategoryLabels = catalogCategoryLabels($bookingServiceCatalog);
    foreach ($bookingServiceCatalog as &$bookingServiceRow) {
        unset($bookingServiceRow['extra_data']);
        if (in_array((string)($bookingServiceRow['category'] ?? ''), ['add_ons', 'additional_services'], true)) {
            $bookingServiceRow['category'] = 'services';
        } elseif (($bookingServiceRow['category'] ?? '') === 'services' && ($bookingServiceRow['service_key'] ?? '') === 'honeymoon_resort') {
            $bookingServiceRow['category'] = 'honeymoon_experience';
        } elseif (($bookingServiceRow['category'] ?? '') === 'services' && in_array(($bookingServiceRow['service_key'] ?? ''), ['fireworks', 'sky_lanterns', 'violin_perf'], true)) {
            $bookingServiceRow['category'] = 'romantic_extras';
        }
    }
    unset($bookingServiceRow);

    /* Wedding packages live in their own `packages` table (they are not
       services rows). The cards below render from this list, and the
       package button posts packages.id. */
    $packageStatement = islaDatabase()->query(
        "SELECT id, package_code, name, description, price, image_path, inclusions, inclusions AS freebies
         FROM packages
         WHERE is_active = 1
         ORDER BY sort_order, price, id"
    );
    $bookingPackages = $packageStatement->fetchAll();
    foreach ($bookingPackages as &$bookingPackage) {
        $bookingPackage['included_service_ids'] = packageIncludedServiceIds($bookingPackage['inclusions'] ?? '', $bookingServiceCatalog);
    }
    unset($bookingPackage);
} catch (Throwable $error) {
    error_log('Isla De Amor booking service catalog error: ' . $error->getMessage());
    $bookingCatalogError = true;
}

$currentUser = null;
if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $currentUser = $_SESSION['user'];
} elseif (!empty($_SESSION['user_id'])) {
    try {
        $userStmt = islaDatabase()->prepare("SELECT id, full_name, email, phone FROM users WHERE id = :id AND status IN ('active', 'vip') LIMIT 1");
        $userStmt->execute(['id' => (int)$_SESSION['user_id']]);
        $uRow = $userStmt->fetch();
        if ($uRow) {
            $currentUser = [
                'id' => (int)$uRow['id'],
                'name' => $uRow['full_name'],
                'email' => $uRow['email'],
                'phone' => $uRow['phone'] ?? '',
                'role' => 'customer'
            ];
            $_SESSION['user'] = $currentUser;
        }
    } catch (Throwable $e) {
    }
}

function findCatalogItem(array $catalog, string $name, string $category = ''): ?array
{
    foreach ($catalog as $item) {
        if (strcasecmp((string)$item['name'], $name) === 0) {
            if ($category === '' || strcasecmp((string)$item['category'], $category) === 0) {
                return $item;
            }
        }
    }
    return null;
}

/**
 * @param mixed $value
 */
function bookingCatalogEscape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Resolve database image paths from the frontend/pages directory.
 * Database values are stored relative to the project root (for example
 * images/garden_estate.jpg or uploads/services/example.png).
 */
function bookingCatalogImage(mixed $value): string
{
    $image = trim((string)$value);
    if ($image === '') {
        return '../../images/hero/placeholder.svg';
    }
    if (preg_match('~^(?:https?:)?//|^(?:data:|blob:|/)~i', $image)) {
        return $image;
    }
    $image = ltrim(str_replace('\\', '/', $image), './');
    return '../../' . $image;
}

/**
 * @param mixed $value
 * @return array<int, string>
 */
function bookingPackageFeatures(mixed $value): array
{
    $decoded = json_decode((string)$value, true);
    if (is_array($decoded)) {
        return array_values(array_filter(array_map('strval', $decoded), static fn($item): bool => trim($item) !== ''));
    }
    return array_values(array_filter(array_map('trim', preg_split('/[\r\n|]+/', (string)$value) ?: []), static fn($item): bool => $item !== ''));
}
?>
<!DOCTYPE html>

<html lang="en">

<head>
    <link rel="icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="shortcut icon" type="<?= htmlspecialchars(app_site_logo_mime_type(), ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <meta name="theme-color" content="#fffaf7">
    <meta name="csrf-token" content="<?= bookingCatalogEscape($bookingCsrfToken) ?>">
    <meta name="booking-submission-token" content="<?= htmlspecialchars($bookingSubmissionToken, ENT_QUOTES, 'UTF-8') ?>">
    <script>
        window.islaBookingCatalog = <?= json_encode($bookingServiceCatalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]' ?>;
        window.islaPackages = <?= json_encode($bookingPackages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: '[]' ?>;
        window.islaCurrentUser = <?= json_encode($currentUser, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: 'null' ?>;
    </script>

    <?php app_public_meta('Book Your Dream Wedding', 'Choose your wedding date, compare package inclusions and request a reservation.', 'frontend/pages/Book_Now.php'); ?>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- MAIN CSS (custom theme overrides Bootstrap to preserve the original design) -->
    <link rel="stylesheet" href="../css/Book_Now.css?v=20261210-fit-details">
    <link rel="stylesheet" href="../css/booking-date-calendar.css?v=20261206">

    <!-- GOOGLE FONTS -->
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    <!-- FONT AWESOME: loaded only once -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/delete-confirm.css?v=20261205-site-dialogs">
    <link id="islaThemeStylesheet" rel="stylesheet" href="../../api/theme.css.php">
    <script src="../js/delete-confirm.js?v=20261205-site-dialogs"></script>
</head>

<body class="booking-page">

    <!-- =====================================================
         ANIMATED BACKGROUND
    ====================================================== -->

    <div class="molten-metal-bg" aria-hidden="true">

        <div class="metal-orb orb-one"></div>
        <div class="metal-orb orb-two"></div>
        <div class="metal-orb orb-three"></div>

        <div class="floating-lines">
            <span class="floating-line line-one"></span>
            <span class="floating-line line-two"></span>
            <span class="floating-line line-three"></span>
            <span class="floating-line line-four"></span>
            <span class="floating-line line-five"></span>
            <span class="floating-line line-six"></span>
        </div>

        <div class="metal-grain"></div>

    </div>


    <!-- =====================================================
         BOOKING LOADER
    ====================================================== -->

    <div class="booking-loader" id="bookingLoader" hidden aria-hidden="true" role="status" aria-live="polite">
        <div class="booking-heart"></div>

        <h3>Creating Your Dream Wedding...</h3>

        <p>Preparing your beautiful island celebration.</p>
    </div>


    <!-- =====================================================
         SHARED HOMEPAGE NAVBAR
    ====================================================== -->

    <nav class="navbar" aria-label="Main navigation">

        <!-- LOGO -->
        <a href="../../index.php" class="logo-section">
            <img
                src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> logo" data-electric-logo="true">

            <span class="logo-text"><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <!-- MAIN LINKS -->
        <div class="nav-links">

            <a href="../../index.php">Home</a>

            <a href="Services.php">Services</a>

            <a href="Contact_Us.php">Contact</a>

            <a href="Book_Now.php" class="btn-booknow" aria-current="page">
                <i class="fa-regular fa-calendar-check"
                    aria-hidden="true"></i>
                Book Now
            </a>

        </div>

        <!-- NAVIGATION TOOLS -->
        <div class="nav-right-section">

            <div class="nav-tools">

                <!-- SEARCH -->
                <button
                    type="button"
                    class="nav-icon-btn"
                    id="searchToggle"
                    aria-label="Open search"
                    aria-expanded="false"
                    aria-controls="floatingSearchPanel"
                    title="Search services">

                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>

                <!-- THEME TOGGLE -->
                <button
                    type="button"
                    class="nav-icon-btn theme-toggle"
                    id="themeToggle"
                    aria-label="Switch theme"
                    aria-pressed="false"
                    title="Switch theme">

                    <span id="themeIcon" aria-hidden="true">☾</span>
                </button>

            </div>

            <!-- HEART ACCOUNT MENU -->
            <div class="heart-menu-wrapper">

                <button
                    type="button"
                    id="menuToggle"
                    class="heart-menu-btn"
                    aria-label="Open account menu"
                    aria-expanded="false"
                    aria-controls="menuDropdown">

                    <i
                        class="fa-regular fa-heart"
                        aria-hidden="true">
                    </i>
                </button>

                <div
                    id="menuDropdown"
                    class="heart-menu-dropdown"
                    aria-hidden="true">
                </div>

            </div>

        </div>

    </nav>

    <!-- =====================================================
         FLOATING SEARCH PANEL
    ====================================================== -->

    <section
        class="floating-search-panel"
        id="floatingSearchPanel"
        aria-label="Search wedding services"
        hidden>

        <label for="searchInput">Search wedding services</label>

        <div class="search-box">

            <input
                type="search"
                id="searchInput"
                name="search"
                placeholder="Search venues, gowns, catering..."
                autocomplete="off">

            <button
                type="button"
                id="searchBtn"
                aria-label="Search">

                <i class="fa-solid fa-magnifying-glass"
                    aria-hidden="true"></i>
            </button>

        </div>

        <p id="searchResultMessage" aria-live="polite"></p>

    </section>


    <!-- =====================================================
         BOOKING HERO
    ====================================================== -->

    <header class="booking-hero" style="--page-hero-image: url('<?= bookingCatalogEscape($bookingHeroImage) ?>')">

        <div class="hero-decoration" aria-hidden="true">
            <span class="hero-line"></span>
            <span class="hero-circle"></span>
        </div>

        <div class="hero-content">

            <p class="eyebrow">
                <i class="fas fa-gem" aria-hidden="true"></i>
                Luxury Wedding Reservations
            </p>

            <h1>
                Begin Your Forever
                <span>With <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>

            <p class="hero-copy">
                Every love story deserves a beautiful beginning.
                Create your dream island wedding with our curated
                luxury packages, breathtaking venues, and
                unforgettable wedding experiences.
            </p>

            <div class="hero-actions">

                <a href="#weddingPackages" class="btn-primary">
                    Explore Packages
                    <i class="fas fa-arrow-down" aria-hidden="true"></i>
                </a>

                <a href="Services.php" class="btn-secondary">
                    Explore Services
                </a>

            </div>

            <div class="hero-note">
                <i class="fas fa-heart" aria-hidden="true"></i>
                Made for your once-in-a-lifetime celebration.
            </div>

        </div>

    </header>


    <!-- =====================================================
         MAIN BOOKING CONTENT
    ====================================================== -->

    <main class="booking-shell">

        <!-- BOOKING INTRODUCTION -->
        <section class="booking-intro">

            <p class="eyebrow">Your Journey Starts Here</p>

            <h2>
                Design Your
                <span>Dream Wedding</span>
            </h2>

            <p>
                Choose the perfect wedding package and customize
                every detail of your special celebration.
                Our team is here to make your dream come true.
            </p>

        </section>

        <!-- =================================================
     WEDDING PACKAGES WITH CHILDREN'S ATTIRE
================================================== -->

        <section class="package-section" id="weddingPackages">

            <div class="section-heading">
                <p class="eyebrow">Exclusive Wedding Collections</p>
                <h2>Choose Your Wedding Package</h2>
                <p>
                    Beautifully planned wedding celebrations with elegant
                    styling, complete wedding coordination, and adorable
                    outfits for your little wedding entourage.
                </p>
            </div>

            <div class="package-grid">
                <?php if ($bookingCatalogError): ?>
                    <p class="catalog-message" role="status">Wedding packages are temporarily unavailable. Please try again later.</p>
                <?php elseif (!$bookingPackages): ?>
                    <p class="catalog-message">No published wedding packages are available right now.</p>
                <?php else: ?>
                    <?php foreach ($bookingPackages as $package): ?>
                        <?php
                        $packageName = (string)$package['name'];
                        $packagePrice = (float)$package['price'];
                        $packageLabel = ['Essential' => 'Simple & Beautiful', 'Silver' => 'Elegant Celebration', 'Gold' => 'Premium Experience', 'Diamond' => 'Ultimate Luxury'][$packageName] ?? 'Wedding Collection';
                        $packageIcon = $packageName === 'Gold' ? 'fa-crown' : 'fa-gem';
                        ?>
                        <article class="package-card<?= $packageName === 'Gold' ? ' package-featured' : '' ?>">
                            <?php if ($packageName === 'Gold'): ?><div class="package-ribbon">Most Popular</div><?php endif; ?>
                            <div class="booking-package-image-wrap">
                                <img class="booking-package-image"
                                    src="<?= bookingCatalogEscape(bookingCatalogImage($package['image_path'] ?? '')) ?>"
                                    alt="<?= bookingCatalogEscape($packageName) ?> wedding package"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='../../images/hero/placeholder.svg';">
                            </div>
                            <div class="package-icon"><i class="fas <?= bookingCatalogEscape($packageIcon) ?>" aria-hidden="true"></i></div>
                            <p class="package-label"><?= bookingCatalogEscape($packageLabel) ?></p>
                            <h3><?= bookingCatalogEscape($packageName) ?></h3>
                            <p class="package-price">₱<?= number_format($packagePrice, $packagePrice === floor($packagePrice) ? 0 : 2) ?></p>
                            <p class="package-description"><?= bookingCatalogEscape($package['description']) ?></p>

                            <button type="button" class="package-select-btn" data-package="<?= bookingCatalogEscape($packageName) ?>" data-service-id="<?= (int)$package['id'] ?>" data-price="<?= bookingCatalogEscape((string)$packagePrice) ?>">Choose <?= bookingCatalogEscape($packageName) ?></button>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </section>


        <!-- =================================================
             BOOKING FORM
        ================================================== -->

        <section class="booking-card booking-card--luxury">

            <div class="card-header">

                <button
                    class="back-btn"
                    type="button"
                    onclick="history.back()">

                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Back
                </button>

                <div>
                    <p class="eyebrow">Private Wedding Reservation</p>

                    <h2>Customize Your Celebration</h2>

                    <p>
                        Complete your details and personalize
                        your wedding experience.
                    </p>
                </div>

            </div>


            <form id="bookingForm" class="booking-form" action="Book_Now.php" method="POST">

                <!-- SELECTED PACKAGE -->
                <div class="form-panel selected-package-panel">

                    <h3>
                        <i class="fas fa-gem" aria-hidden="true"></i>
                        Your Selected Package
                    </h3>

                    <div
                        class="selected-service-summary"
                        id="selectedServiceSummary">

                        <p>No package selected yet. You can choose one above.</p>

                    </div>

                    <div class="field">

                        <label for="selectedPackage">Wedding Package</label>

                        <select id="selectedPackage" name="selectedPackage">
                            <option value="" data-price="0">
                                Select a Wedding Package
                            </option>
                            <?php foreach ($bookingPackages as $package): ?>
                                <?php $packagePrice = (float)$package['price']; ?>
                                <option value="<?= bookingCatalogEscape($package['name']) ?>"
                                    data-price="<?= bookingCatalogEscape((string)$packagePrice) ?>"
                                    data-id="<?= (int)$package['id'] ?>">
                                    <?= bookingCatalogEscape($package['name']) ?> - ₱<?= number_format($packagePrice, $packagePrice === floor($packagePrice) ? 0 : 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                    </div>

                </div>


                <!-- 01: CLIENT INFORMATION -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">01</span>

                        <div>
                            <h3>Client Information</h3>
                            <p>Tell us about the beautiful couple.</p>
                        </div>
                    </div>

                    <div class="form-section">

                        <div class="field">
                            <label for="clientName">Full Name *</label>

                            <input
                                type="text"
                                id="clientName"
                                name="clientName"
                                autocomplete="name"
                                value="<?= bookingCatalogEscape($currentUser['name'] ?? '') ?>"
                                placeholder="Enter your complete name"
                                required>
                        </div>

                        <div class="field">
                            <label for="clientEmail">Email Address *</label>

                            <input
                                type="email"
                                id="clientEmail"
                                name="email"
                                autocomplete="email"
                                value="<?= bookingCatalogEscape($currentUser['email'] ?? '') ?>"
                                placeholder="you@example.com"
                                required>
                        </div>

                        <div class="field">
                            <label for="clientPhone">Phone Number *</label>

                            <input
                                type="tel"
                                id="clientPhone"
                                name="phone"
                                autocomplete="tel"
                                value="<?= bookingCatalogEscape($currentUser['phone'] ?? '') ?>"
                                placeholder="+63 900 000 0000"
                                required>
                        </div>

                        <div class="field">
                            <label for="eventLocation">Event Location</label>

                            <input
                                type="text"
                                id="eventLocation"
                                name="location"
                                placeholder="Enter preferred wedding location">
                        </div>

                        <div class="field">
                            <label for="guestCount">Expected Number of Guests *</label>

                            <input
                                type="number"
                                id="guestCount"
                                name="guestCount"
                                min="1"
                                placeholder="Example: 100"
                                required>

                            <div
                                id="guestRecommendation"
                                class="guest-recommendation"
                                aria-live="polite">
                            </div>
                        </div>

                    </div>

                </div>


                <!-- 02: WEDDING DETAILS -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">02</span>

                        <div>
                            <h3>Wedding Details</h3>
                            <p>Choose the style of your dream wedding.</p>
                        </div>
                    </div>

                    <div class="form-section">

                        <div class="field">
                            <label for="weddingType">Wedding Type</label>

                            <select id="weddingType" name="weddingType">
                                <option value="">Select Wedding Type</option>
                                <option value="Beach Wedding">Beach Wedding</option>
                                <option value="Garden Wedding">Garden Wedding</option>
                                <option value="Church Wedding">Church Wedding</option>
                                <option value="Luxury Resort Wedding">Luxury Resort Wedding</option>
                                <option value="Civil Wedding">Civil Wedding</option>
                                <option value="Intimate Wedding">Intimate Wedding</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="weddingDate">Preferred Wedding Date *</label>

                            <input
                                type="date"
                                id="weddingDate"
                                name="weddingDate"
                                min="<?= date('Y-m-d') ?>"
                                required>
                        </div>

                        <div class="field">
                            <label for="eventTime">Preferred Wedding Time</label>
                            <input type="time" id="eventTime" name="eventTime">
                        </div>

                    </div>

                    <h4 class="subheading"><?= htmlspecialchars($bookingContent['booking_theme_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h4>

                    <div class="theme-options">
                        <?php foreach ($bookingThemeOptions as $themeIndex => $themeOption): ?>
                            <label>
                                <input type="radio" name="theme" value="<?= htmlspecialchars($themeOption, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <span><i class="fas <?= ['fa-seedling', 'fa-umbrella-beach', 'fa-crown', 'fa-gem'][$themeIndex % 4] ?>"></i> <?= htmlspecialchars($themeOption, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                </div>


                <!-- 03: VENUE -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">03</span>

                        <div>
                            <h3>Wedding Venue</h3>
                            <p>Find the perfect place to say "I do".</p>
                        </div>
                    </div>

                    <div class="select-stack">

                        <div class="field">
                            <label for="venueSelect">Select Wedding Venue</label>

                            <select
                                id="venueSelect"
                                class="price-select"
                                data-category="venues"
                                name="venue">

                                <option value="" data-price="0">Select Venue</option>
                                <?php
                                $renderedVenues = 0;
                                foreach ($bookingServiceCatalog as $service):
                                    if ($service['category'] === 'venues'):
                                        $renderedVenues++;
                                        $sPrice = (float)$service['price'];
                                ?>
                                        <option value="<?= bookingCatalogEscape($service['name']) ?>"
                                            data-price="<?= bookingCatalogEscape((string)$sPrice) ?>"
                                            data-id="<?= (int)$service['id'] ?>">
                                            <?= bookingCatalogEscape($service['name']) ?> - ₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?>
                                        </option>
                                    <?php
                                    endif;
                                endforeach;
                                if ($renderedVenues === 0): ?>
                                    <option value="" disabled>No published wedding venues available</option>
                                <?php endif; ?>

                            </select>
                        </div>

                    </div>

                </div>


                <!-- 04: GOWN -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">04</span>

                        <div>
                            <h3>Wedding Gown Collection</h3>
                            <p>Discover the perfect gown for your special day.</p>
                        </div>
                    </div>

                    <div class="select-stack">

                        <div class="field">
                            <label for="gownSelect">Select Wedding Gown</label>

                            <select
                                id="gownSelect"
                                class="price-select"
                                data-category="gowns"
                                name="gown">

                                <option value="" data-price="0">Select Wedding Gown</option>
                                <?php
                                $renderedGowns = 0;
                                foreach ($bookingServiceCatalog as $service):
                                    if ($service['category'] === 'gowns'):
                                        $renderedGowns++;
                                        $sPrice = (float)$service['price'];
                                ?>
                                        <option value="<?= bookingCatalogEscape($service['name']) ?>"
                                            data-price="<?= bookingCatalogEscape((string)$sPrice) ?>"
                                            data-id="<?= (int)$service['id'] ?>">
                                            <?= bookingCatalogEscape($service['name']) ?> - ₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?>
                                        </option>
                                    <?php
                                    endif;
                                endforeach;
                                if ($renderedGowns === 0): ?>
                                    <option value="" disabled>No published wedding gowns available</option>
                                <?php endif; ?>

                            </select>
                        </div>

                        <div class="fit-fields">
                            <div class="field">
                                <label for="gownSize">Gown Size (optional)</label>
                                <select id="gownSize" name="gownSize">
                                    <option value="">Not provided</option>
                                    <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $size): ?>
                                        <option value="<?= $size ?>"><?= $size ?></option>
                                    <?php endforeach; ?>
                                    <option value="custom">Custom / not sure</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="gownHeightCm">Height (cm, optional)</label>
                                <select id="gownHeightCm" name="gownHeightCm">
                                    <option value="">Not provided</option>
                                    <?php for ($height = 140; $height <= 220; $height += 5): ?>
                                        <option value="<?= $height ?>"><?= $height ?> cm</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="gownWeightKg">Weight (kg, optional)</label>
                                <select id="gownWeightKg" name="gownWeightKg">
                                    <option value="">Not provided</option>
                                    <?php for ($weight = 40; $weight <= 150; $weight += 5): ?>
                                        <option value="<?= $weight ?>"><?= $weight ?> kg</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                    </div>

                </div>


                <!-- 05: GROOM SUIT -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">05</span>

                        <div>
                            <h3>Groom Suit Collection</h3>
                            <p>A sophisticated look for the groom.</p>
                        </div>
                    </div>

                    <div class="select-stack">

                        <div class="field">
                            <label for="suitSelect">Select Groom Suit</label>

                            <select
                                id="suitSelect"
                                class="price-select"
                                data-category="suits"
                                name="suit">

                                <option value="" data-price="0">Select Groom Suit</option>
                                <?php
                                $renderedSuits = 0;
                                foreach ($bookingServiceCatalog as $service):
                                    if ($service['category'] === 'suits'):
                                        $renderedSuits++;
                                        $sPrice = (float)$service['price'];
                                ?>
                                        <option value="<?= bookingCatalogEscape($service['name']) ?>"
                                            data-price="<?= bookingCatalogEscape((string)$sPrice) ?>"
                                            data-id="<?= (int)$service['id'] ?>">
                                            <?= bookingCatalogEscape($service['name']) ?> - ₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?>
                                        </option>
                                    <?php
                                    endif;
                                endforeach;
                                if ($renderedSuits === 0): ?>
                                    <option value="" disabled>No published groom suits available</option>
                                <?php endif; ?>

                            </select>
                        </div>

                        <div class="fit-fields">
                            <div class="field">
                                <label for="suitSize">Suit Size (optional)</label>
                                <select id="suitSize" name="suitSize">
                                    <option value="">Not provided</option>
                                    <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $size): ?>
                                        <option value="<?= $size ?>"><?= $size ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="suitHeightCm">Height (cm, optional)</label>
                                <select id="suitHeightCm" name="suitHeightCm">
                                    <option value="">Not provided</option>
                                    <?php for ($height = 140; $height <= 220; $height += 5): ?>
                                        <option value="<?= $height ?>"><?= $height ?> cm</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label for="suitWeightKg">Weight (kg, optional)</label>
                                <select id="suitWeightKg" name="suitWeightKg">
                                    <option value="">Not provided</option>
                                    <?php for ($weight = 40; $weight <= 150; $weight += 5): ?>
                                        <option value="<?= $weight ?>"><?= $weight ?> kg</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                    </div>

                </div>


                <!-- 06: FOOD PACKAGES -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">06</span>

                        <div>
                            <h3>Food Packages</h3>
                            <p>Delicious dining experiences for your guests.</p>
                        </div>
                    </div>

                    <div class="choice-panel" data-category="food">
                        <?php
                        $renderedFood = 0;
                        foreach ($bookingServiceCatalog as $service):
                            if ($service['category'] === 'food'):
                                $renderedFood++;
                                $sPrice = (float)$service['price'];
                        ?>
                                <label>
                                    <input
                                        type="checkbox"
                                        class="price-check"
                                        name="food"
                                        value="<?= bookingCatalogEscape($service['name']) ?>"
                                        data-id="<?= (int)$service['id'] ?>"
                                        data-price="<?= bookingCatalogEscape((string)$sPrice) ?>">
                                    <span><?= bookingCatalogEscape($service['name']) ?></span>
                                    <span>₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?></span>
                                </label>
                            <?php
                            endif;
                        endforeach;
                        if ($renderedFood === 0): ?>
                            <p class="catalog-empty">No published food packages are currently available.</p>
                        <?php endif; ?>
                    </div>

                </div>


                <!-- 07: ADDITIONAL SERVICES -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">07</span>

                        <div>
                            <h3>Additional Wedding Services</h3>
                            <p>Complete your celebration with professional services.</p>
                        </div>
                    </div>

                    <div class="choice-panel" data-category="additional_services">
                        <?php
                        $additionalCategories = ['services'];
                        $renderedAdditional = 0;
                        foreach ($bookingServiceCatalog as $service):
                            if (in_array((string)$service['category'], $additionalCategories, true)):
                                $renderedAdditional++;
                                $sPrice = (float)$service['price'];
                        ?>
                                <label>
                                    <input type="checkbox" class="price-check" name="otherServices"
                                        value="<?= bookingCatalogEscape($service['name']) ?>"
                                        data-id="<?= (int)$service['id'] ?>"
                                        data-price="<?= bookingCatalogEscape((string)$sPrice) ?>">
                                    <span><?= bookingCatalogEscape($service['name']) ?></span>
                                    <span>₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?></span>
                                </label>
                            <?php
                            endif;
                        endforeach;
                        if ($renderedAdditional === 0):
                            ?>
                            <p class="catalog-empty">No additional wedding services are currently available.</p>
                        <?php endif; ?>
                    </div>

                </div>


                <!-- 08: HONEYMOON -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">08</span>

                        <div>
                            <h3>Honeymoon Experience</h3>
                            <p>Continue your love story in paradise.</p>
                        </div>
                    </div>

                    <div class="choice-panel" data-category="honeymoon_experience">
                        <?php
                        $renderedHoneymoon = 0;
                        foreach ($bookingServiceCatalog as $service):
                            if ((string)$service['category'] === 'honeymoon_experience'):
                                $renderedHoneymoon++;
                                $sPrice = (float)$service['price'];
                        ?>
                                <label>
                                    <input type="checkbox" class="price-check" name="honeymoon"
                                        value="<?= bookingCatalogEscape($service['name']) ?>"
                                        data-id="<?= (int)$service['id'] ?>"
                                        data-price="<?= bookingCatalogEscape((string)$sPrice) ?>">
                                    <span><?= bookingCatalogEscape($service['name']) ?></span>
                                    <span>₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?></span>
                                </label>
                            <?php
                            endif;
                        endforeach;
                        if ($renderedHoneymoon === 0):
                            ?>
                            <p class="catalog-empty">No honeymoon experiences are currently available.</p>
                        <?php endif; ?>
                    </div>

                </div>


                <!-- 09: ROMANTIC EXTRAS -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">09</span>

                        <div>
                            <h3>Special Romantic Extras</h3>
                            <p>Add magical moments to your celebration.</p>
                        </div>
                    </div>

                    <div class="choice-panel" data-category="romantic_extras">
                        <?php
                        $renderedRomantic = 0;
                        foreach ($bookingServiceCatalog as $service):
                            if ((string)$service['category'] === 'romantic_extras'):
                                $renderedRomantic++;
                                $sPrice = (float)$service['price'];
                        ?>
                                <label>
                                    <input type="checkbox" class="price-check" name="romanticExtras"
                                        value="<?= bookingCatalogEscape($service['name']) ?>"
                                        data-id="<?= (int)$service['id'] ?>"
                                        data-price="<?= bookingCatalogEscape((string)$sPrice) ?>">
                                    <span><?= bookingCatalogEscape($service['name']) ?></span>
                                    <span>₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?></span>
                                </label>
                            <?php
                            endif;
                        endforeach;
                        if ($renderedRomantic === 0):
                            ?>
                            <p class="catalog-empty">No special romantic extras are currently available.</p>
                        <?php endif; ?>
                    </div>

                </div>


                <?php
                $reservedBookingCategories = ['venues', 'gowns', 'suits', 'food', 'services', 'add_ons', 'additional_services', 'packages', 'honeymoon_experience', 'romantic_extras'];
                $customBookingCategories = [];
                foreach ($bookingServiceCatalog as $service) {
                    $categoryKey = (string)($service['category'] ?? '');
                    if ($categoryKey !== '' && !in_array($categoryKey, $reservedBookingCategories, true)) {
                        $customBookingCategories[$categoryKey][] = $service;
                    }
                }
                foreach ($customBookingCategories as $categoryKey => $categoryServices):
                    $categoryTitle = $bookingCategoryLabels[$categoryKey] ?? ucwords(str_replace(['_', '-'], ' ', $categoryKey));
                ?>
                    <div class="form-panel custom-category-panel" data-category="<?= bookingCatalogEscape($categoryKey) ?>">
                        <div class="panel-heading">
                            <span class="panel-number">ï¼‹</span>
                            <div>
                                <h3><?= bookingCatalogEscape($categoryTitle) ?></h3>
                                <p>Choose any additional experience you would like included in your celebration.</p>
                            </div>
                        </div>
                        <div class="checkbox-grid">
                            <?php foreach ($categoryServices as $service): $sPrice = (float)$service['price'];
                                $serviceFreebies = bookingPackageFeatures($service['freebies'] ?? ''); ?>
                                <label>
                                    <input type="checkbox" class="price-check" name="customServices"
                                        value="<?= bookingCatalogEscape($service['name']) ?>"
                                        data-id="<?= (int)$service['id'] ?>"
                                        data-price="<?= bookingCatalogEscape((string)$sPrice) ?>">
                                    <span><?= bookingCatalogEscape($service['name']) ?></span>
                                    <span>₱<?= number_format($sPrice, $sPrice === floor($sPrice) ? 0 : 2) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- WEDDING FREEBIES -->
                <div class="bonus-section">

                    <div class="bonus-heading">

                        <i class="fas fa-gift" aria-hidden="true"></i>

                        <div>
                            <h3><?= htmlspecialchars($bookingContent['freebies_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>

                            <p><?= htmlspecialchars($bookingContent['freebies_description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                        </div>

                    </div>

                    <div class="bonus-grid">
                        <?php if ($bookingFreebies): ?>
                            <?php foreach ($bookingFreebies as $freebie): ?>
                                <div class="bonus-item"><i class="fas fa-gift" aria-hidden="true"></i><span><?= htmlspecialchars($freebie, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">Complimentary inclusions will appear here when published services or packages include freebies.</p>
                        <?php endif; ?>
                    </div>

                    <p class="bonus-note">
                        <i class="fas fa-info-circle"></i>
                        Freebie items are maintained by the administrator in Admin Settings.
                    </p>

                </div>


                <!-- 10: LOVE STORY -->
                <div class="form-panel">

                    <div class="panel-heading">
                        <span class="panel-number">10</span>

                        <div>
                            <h3>Your Love Story</h3>
                            <p>Tell us what makes your relationship special.</p>
                        </div>
                    </div>

                    <div class="field">

                        <label for="loveStory">Tell Us About Your Dream Wedding</label>

                        <textarea
                            id="loveStory"
                            name="loveStory"
                            rows="5"
                            placeholder="Tell us about your journey together, preferred wedding style, and dream celebration..."></textarea>

                    </div>

                </div>


                <!-- WEDDING INSPIRATION -->
                <section class="inspiration-gallery">

                    <div class="section-heading">
                        <p class="eyebrow"><?= htmlspecialchars($bookingContent['inspiration_eyebrow'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>

                        <h3><?= htmlspecialchars($bookingContent['featured_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>

                        <p><?= htmlspecialchars($bookingContent['inspiration_description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </div>

                    <div class="gallery-grid">

                        <img
                            src="../../images/inspiration1.jpg"
                            alt="Island wedding inspiration"
                            loading="lazy">

                        <img
                            src="../../images/inspiration2.jpg"
                            alt="Romantic wedding inspiration"
                            loading="lazy">

                        <img
                            src="../../images/inspiration3.jpg"
                            alt="Elegant wedding inspiration"
                            loading="lazy">

                    </div>

                </section>


                <!-- LOVE METER -->
                <section class="love-meter">

                    <div class="love-meter-heading">
                        <i class="fas fa-heart" aria-hidden="true"></i>
                        <h3>Your Love Meter</h3>
                    </div>

                    <p>Your forever begins with a beautiful decision.</p>

                    <div class="meter-bar">
                        <div class="meter-fill" style="width:100%;"></div>
                    </div>

                    <span id="lovePercent">100%</span>

                </section>


                <!-- COUNTDOWN AND TOTAL PRICE -->
                <section class="booking-summary"
                    aria-label="Wedding booking summary">

                    <div class="wedding-countdown">

                        <div class="count-box">
                            <h4 id="countDays">0</h4>
                            <span>Days</span>
                        </div>

                        <div class="count-box">
                            <h4 id="countHours">0</h4>
                            <span>Hours</span>
                        </div>

                        <div class="count-box">
                            <h4 id="countMinutes">0</h4>
                            <span>Minutes</span>
                        </div>

                    </div>

                    <div class="total-section">

                        <div>
                            <span>Estimated Wedding Investment</span>
                            <p>Your customized wedding total</p>
                        </div>

                        <strong id="totalPrice">₱0.00</strong>

                    </div>

                </section>


                <!-- PAYMENT METHOD -->
                <section class="form-panel payment-method-panel" aria-labelledby="paymentMethodHeading">
                    <div class="panel-heading">
                        <span class="panel-number">11</span>
                        <div>
                            <h3 id="paymentMethodHeading">Payment &amp; Deposit</h3>
                            <p>GCash and bank transfers require a 50% deposit with receipt proof. Your booking stays pending until the team verifies it.</p>
                        </div>
                    </div>

                    <div class="field">
                        <label for="paymentMethod">Payment method</label>
                        <select id="paymentMethod" name="paymentMethod" required>
                            <option value="">Choose a payment method</option>
                            <option value="GCash">GCash (manual verification)</option>
                            <option value="Bank Transfer">Bank Transfer (your bank app)</option>
                            <option value="Cash / On-site">Cash / On-site payment</option>
                        </select>
                        <small class="form-text">This site does not charge your account. For GCash or bank transfer, get official recipient details from <a href="Contact_Us.php">our team</a> before sending money. Transfers are verified manually.</small>
                    </div>
                    <p class="form-text" id="paymentDepositEstimate" aria-live="polite">Choose a payment method to see any required deposit.</p>

                    <div class="field">
                        <label for="paymentReference">Reference number (optional)</label>
                        <input type="text" id="paymentReference" name="paymentReference" maxlength="120" placeholder="GCash / bank reference number">
                    </div>
                    <div class="field" id="paymentReceiptWrap">
                        <label for="paymentReceipt">Deposit receipt screenshot <span class="receipt-required-mark" id="receiptRequiredMark">(optional during booking)</span></label>
                        <input type="file" id="paymentReceipt" name="paymentReceipt" accept="image/png,image/jpeg,image/webp">
                        <small class="form-text" id="paymentReceiptHelp">You may book first, then submit GCash/bank proof from My Bookings after confirmation. Uploading proof here is optional. Files: JPG, PNG, or WEBP up to 5 MB.</small>
                    </div>
                </section>


                <!-- BOOKING TERMS -->
                <div class="booking-terms">

                    <label for="agreeTerms">

                        <input
                            type="checkbox"
                            id="agreeTerms"
                            name="agreeTerms"
                            required>

                        <span>
                            I confirm that the information I provided
                            is accurate and agree to be contacted by
                            <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> regarding my wedding reservation.
                        </span>

                    </label>

                </div>

                <p class="booking-disclaimer">
                    Before booking, please review our
                    <a href="Booking_Information.php" target="_blank" rel="noopener">booking, cancellation, refund and privacy information</a> (opens in a new tab).
                    Refunds are handled manually and may be reduced by previously agreed non-refundable booking costs.
                </p>


                <!-- SUBMIT BOOKING -->
                <button
                    class="submit-btn rotating-border"
                    type="submit">

                    <i class="fas fa-heart" aria-hidden="true"></i>
                    Reserve My Dream Wedding

                </button>

                <p class="booking-disclaimer">
                    <i class="fas fa-lock" aria-hidden="true"></i>
                    Your booking information is submitted privately
                    to the <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> wedding planning team.
                </p>

            </form>

        </section>

    </main>


    <!-- =====================================================
         BOOKING SUCCESS MODAL
    ====================================================== -->

    <div
        class="success-modal"
        id="successModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="successTitle"
        hidden>

        <div class="success-card">

            <div class="success-icon">
                <i class="fas fa-heart" aria-hidden="true"></i>
            </div>

            <h2 id="successTitle">Congratulations!</h2>

            <p><strong>Your booking request has been received.</strong></p>
            <p>
                Thank you for choosing <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.
                Your love story deserves a beautiful celebration!
            </p>
            <p class="booking-success-label"><strong>Pending admin approval</strong></p>

            <p>
                Our wedding planning team will review your reservation and manually verify your deposit.
                No payment is processed automatically by this website.
            </p>

            <button type="button" id="closeSuccess">
                <i class="fas fa-calendar-check" aria-hidden="true"></i>
                My Bookings
            </button>

        </div>

    </div>


    <!-- =====================================================
        LUXURY FOOTER
    ====================================================== -->

    <footer class="main-footer" id="mainFooter">

        <div class="footer-glow"></div>

        <div class="footer-container">

            <!-- FOOTER BRAND -->
            <a href="../../index.php" class="footer-logo">
                <img src="<?= htmlspecialchars(app_site_logo_url(), ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Logo" data-electric-logo="true">
                <span><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <p>
                Where unforgettable weddings meet breathtaking
                island beauty. Let us turn your dream celebration
                into a beautiful forever.
            </p>

            <div class="footer-socials">

                <a href="https://www.facebook.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>

                <a href="https://www.instagram.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>

                <a href="https://www.tiktok.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="TikTok">
                    <i class="fab fa-tiktok"></i>
                </a>

            </div>

            <!-- QUICK LINKS -->

            <div class="footer-column">

                <h3>Quick Links</h3>

                <!-- FOOTER QUICK LINKS -->
                <ul>
                    <li><a href="../../index.php">Home</a></li>
                    <li><a href="Services.php">Our Services</a></li>
                    <li><a href="Contact_Us.php">Contact Us</a></li>
                    <li><a href="Book_Now.php">Book Now</a></li>
                    <li><a href="My_profile.php">My Profile</a></li>
                    <li><a href="My_bookings.php">My Bookings</a></li>
                </ul>

            </div>

            <!-- WEDDING SERVICES -->

            <div class="footer-column">

                <h3>Wedding Services</h3>

                <ul>
                    <li><a href="Services.php">Wedding Venue</a></li>
                    <li><a href="Services.php">Wedding Gowns</a></li>
                    <li><a href="Services.php">Groom Suits</a></li>
                    <li><a href="Services.php">Catering Packages</a></li>
                    <li><a href="Services.php">Photography &amp; Videography</a></li>
                    <li><a href="Services.php">Wedding Decoration</a></li>
                </ul>

            </div>

            <!-- CONTACT -->

            <div class="footer-contact">

                <h3>Get In Touch</h3>

                <div class="contact-item">

                    <i class="fas fa-envelope"></i>

                    <p>
                        <span>Email</span>
                        <a href="mailto:IslaDeAmor@gmail.com">
                            IslaDeAmor@gmail.com
                        </a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-phone-alt"></i>

                    <p>
                        <span>Phone</span>
                        <a href="tel:+639000000000">
                            +63 900 000 0000
                        </a>
                    </p>

                </div>

                <div class="contact-item">

                    <i class="fas fa-map-marker-alt"></i>

                    <p>
                        <span>Location</span>
                        General Luna, Siargao Island, Philippines
                    </p>

                </div>

                <div class="contact-item">

                    <i class="far fa-clock"></i>

                    <p>
                        <span>Business Hours</span>
                        Monday - Friday: 9:00 AM - 6:00 PM
                        <br>
                        Saturday: 10:00 AM - 4:00 PM
                    </p>

                </div>

            </div>

            <!-- NEWSLETTER -->

            <div class="footer-newsletter">

                <h3>Stay Connected</h3>

                <p>
                    Receive wedding inspiration, exclusive updates,
                    and beautiful island wedding ideas.
                </p>

                <form id="newsletterForm">

                    <div class="newsletter-input">

                        <input
                            type="email"
                            id="newsletterEmail"
                            placeholder="Enter your email address"
                            aria-label="Email address"
                            required>

                        <button type="submit" aria-label="Subscribe">
                            <i class="fas fa-paper-plane"></i>
                        </button>

                    </div>

                </form>

                <small>
                    <i class="fas fa-heart"></i>
                    Made with love by <?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?>
                </small>

            </div>

        </div>

        <!-- FOOTER BOTTOM -->

        <div class="footer-bottom">

            <p>
                &copy; 2026
                <strong><?= htmlspecialchars(app_site_name(), ENT_QUOTES, 'UTF-8') ?> Wedding Planner.</strong>
                All rights reserved.
            </p>

            <div class="footer-bottom-links">

                <a href="Booking_Information.php">Booking &amp; Privacy Information</a>

                <span>|</span>

                <a href="Contact_Us.php">Help &amp; Support</a>

            </div>

            <button
                type="button"
                id="backToTop"
                class="back-to-top"
                aria-label="Back to top"
                title="Back to top">

                <i class="fas fa-arrow-up" aria-hidden="true"></i>

            </button>

        </div>

    </footer>


    <!-- =====================================================
         JAVASCRIPT
    ====================================================== -->

    <!-- jQuery 3.7.1 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap 5 JavaScript bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Isla De Amor booking interactions (jQuery-enabled) -->


    <script src="../js/catalog-search.js?v=20261202-live-categories" defer></script>
    <script src="../js/Book_Now.js?v=20261223-user-theme" defer></script>
    <script src="../js/package-inclusions.js?v=20261204-package-inclusions" defer></script>
    <script src="../js/booking-date-availability.js?v=20261209" defer></script>
    <script src="../js/Favorites.js?v=20261223-dark-fav-backtop-red-badge-contrast" defer></script>
<?php app_analytics_controls(''); ?>
</body>

</html>
