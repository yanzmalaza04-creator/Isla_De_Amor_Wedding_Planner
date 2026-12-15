<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| ISLA DE AMOR — ADMIN DASHBOARD API
| File: api/admin_dashboard.php
|--------------------------------------------------------------------------
*/

require_once dirname(__DIR__) . '/config/admin.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function dashboardResponse(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table'
    );

    $stmt->execute(['table' => $table]);

    return (int)$stmt->fetchColumn() > 0;
}

function getColumns(PDO $pdo, string $table): array
{
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table'
    );

    $stmt->execute(['table' => $table]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function hasColumn(array $columns, string $column): bool
{
    return in_array($column, $columns, true);
}

function safeCount(PDO $pdo, string $sql): int
{
    return (int)$pdo->query($sql)->fetchColumn();
}

try {
    /*
    |--------------------------------------------------------------------------
    | METHOD AND AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        dashboardResponse(405, [
            'ok' => false,
            'message' => 'Method not allowed.',
        ]);
    }

    $adminSession = $_SESSION['admin'] ?? null;

    if (
        !is_array($adminSession) ||
        empty($adminSession['id']) ||
        !in_array($adminSession['role'] ?? '', ['owner', 'admin'], true)
    ) {
        dashboardResponse(401, [
            'ok' => false,
            'message' => 'Admin authentication required.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CSRF VALIDATION
    |--------------------------------------------------------------------------
    */

    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    $requestToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (
        $sessionToken === '' ||
        $requestToken === '' ||
        !hash_equals($sessionToken, $requestToken)
    ) {
        dashboardResponse(403, [
            'ok' => false,
            'message' => 'Invalid security token. Refresh the page.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DATABASE
    |--------------------------------------------------------------------------
    */

    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/booking_completion.php';

    $pdo = islaDatabase();
    bookingCompletePastDuePaid($pdo);

    /*
    |--------------------------------------------------------------------------
    | VERIFY ADMIN ACCOUNT
    |--------------------------------------------------------------------------
    */

    $adminStmt = $pdo->prepare(
        'SELECT id, full_name, email, role, status
         FROM admin_users
         WHERE id = :id
         LIMIT 1'
    );

    $adminStmt->execute([
        'id' => (int)$adminSession['id'],
    ]);

    $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$admin ||
        $admin['status'] !== 'active' ||
        !in_array($admin['role'], ['owner', 'admin'], true)
    ) {
        $_SESSION = [];
        session_destroy();

        dashboardResponse(403, [
            'ok' => false,
            'message' => 'Your admin account is inactive or unauthorized.',
        ]);
    }

    $input = json_decode(
        (string)file_get_contents('php://input'),
        true
    );

    if (!is_array($input)) {
        dashboardResponse(400, [
            'ok' => false,
            'message' => 'Invalid request data.',
        ]);
    }

    $action = (string)($input['action'] ?? 'dashboard');

    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION STATUS
    |--------------------------------------------------------------------------
    | Admin badge counts unread customer messages. The message_threads
    | and messages schema is defined in database/isla_de_amor.sql.
    |--------------------------------------------------------------------------
    */

    if ($action === 'notifications') {
        $unread = 0;
        if (tableExists($pdo, 'messages') && tableExists($pdo, 'message_threads')) {
            $unreadStmt = $pdo->query(
                "SELECT COUNT(*)
                 FROM messages m
                 INNER JOIN message_threads t ON t.id = m.thread_id
                 WHERE m.sender_type = 'customer'
                   AND m.is_read = 0
                   AND t.status <> 'archived'"
            );
            $unread = (int)$unreadStmt->fetchColumn();
        }

        dashboardResponse(200, [
            'ok' => true,
            'supported' => true,
            'unread' => $unread,
        ]);
    }

    if ($action !== 'dashboard') {
        dashboardResponse(400, [
            'ok' => false,
            'message' => 'Unknown action.',
        ]);
    }

    $activityPeriod = $input['activityPeriod'] ?? 'month';
    if (!is_string($activityPeriod) || !in_array($activityPeriod, ['week', 'month', 'year'], true)) {
        dashboardResponse(422, ['ok' => false, 'message' => 'Choose a week, month, or year activity period.']);
    }

    $today = new DateTimeImmutable('today');
    $activityStart = $today->modify('first day of this month')->setTime(0, 0);
    if ($activityPeriod === 'week') {
        $weekValue = $input['activityWeek'] ?? $today->format('Y-m-d');
        $selectedDate = is_string($weekValue) ? DateTimeImmutable::createFromFormat('!Y-m-d', $weekValue) : false;
        if (!$selectedDate || $selectedDate->format('Y-m-d') !== $weekValue) {
            dashboardResponse(422, ['ok' => false, 'message' => 'Choose a valid date for the selected week.']);
        }
        $activityStart = $selectedDate->modify('monday this week')->setTime(0, 0);
        $activityEnd = $activityStart->modify('+7 days');
        $activityPeriodLabel = $activityStart->format('M j') . ' - ' . $activityEnd->modify('-1 day')->format('M j, Y');
    } elseif ($activityPeriod === 'year') {
        $yearValue = $input['activityYear'] ?? $today->format('Y');
        if (!is_string($yearValue) && !is_int($yearValue)) {
            dashboardResponse(422, ['ok' => false, 'message' => 'Choose a valid year.']);
        }
        $yearValue = (string)$yearValue;
        if (!preg_match('/\A\d{4}\z/', $yearValue) || (int)$yearValue < 1900 || (int)$yearValue > 2100) {
            dashboardResponse(422, ['ok' => false, 'message' => 'Choose a year between 1900 and 2100.']);
        }
        $activityStart = new DateTimeImmutable($yearValue . '-01-01');
        $activityEnd = $activityStart->modify('+1 year');
        $activityPeriodLabel = $activityStart->format('Y');
    } else {
        $monthValue = $input['activityMonth'] ?? $today->format('Y-m');
        $selectedMonth = is_string($monthValue) ? DateTimeImmutable::createFromFormat('!Y-m-d', $monthValue . '-01') : false;
        if (!$selectedMonth || $selectedMonth->format('Y-m') !== $monthValue) {
            dashboardResponse(422, ['ok' => false, 'message' => 'Choose a valid month.']);
        }
        $activityStart = $selectedMonth->setTime(0, 0);
        $activityEnd = $activityStart->modify('+1 month');
        $activityPeriodLabel = $activityStart->format('F Y');
    }

    /*
    |--------------------------------------------------------------------------
    | BOOKING STATISTICS
    |--------------------------------------------------------------------------
    */

    $bookingStats = [
        'total' => 0,
        'pending' => 0,
        'confirmed' => 0,
        'cancelled' => 0,
        'completed' => 0,
        'rejected' => 0,
        'revenue' => 0,
    ];

    $recentBookings = [];
    $monthlyActivity = [];
    $activity = [];
    $periodBookings = [
        'total' => 0,
        'pending' => 0,
        'confirmed' => 0,
        'cancelled' => 0,
        'completed' => 0,
        'rejected' => 0,
        'revenue' => 0,
    ];

    if (tableExists($pdo, 'bookings')) {
        $bookingColumns = getColumns($pdo, 'bookings');

        $requiredBookingColumns = [
            'id',
            'client_name',
            'client_email',
            'package_name',
            'wedding_date',
            'total_amount',
            'status',
            'created_at',
        ];

        foreach ($requiredBookingColumns as $column) {
            if (!hasColumn($bookingColumns, $column)) {
                throw new RuntimeException(
                    'Missing bookings column: ' . $column
                );
            }
        }

        $statsStmt = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status = 'pending'), 0) AS pending,
                COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
                COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
                COALESCE(SUM(status = 'completed'), 0) AS completed,
                COALESCE(SUM(status = 'rejected'), 0) AS rejected,
                COALESCE(
                    SUM(
                        CASE
                            WHEN status NOT IN ('cancelled', 'rejected') THEN total_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS revenue
             FROM bookings"
        );

        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        foreach (array_keys($bookingStats) as $key) {
            $bookingStats[$key] = $key === 'revenue'
                ? (float)($stats[$key] ?? 0)
                : (int)($stats[$key] ?? 0);
        }

        $recentStmt = $pdo->query(
            "SELECT
                id,
                client_name,
                client_email,
                package_name,
                wedding_date,
                status,
                total_amount,
                created_at
             FROM bookings
             ORDER BY created_at DESC, id DESC
             LIMIT 5"
        );

        $recentBookings = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

        /*
        |--------------------------------------------------------------------------
        | LAST SIX MONTHS
        |--------------------------------------------------------------------------
        */

        $activityStmt = $pdo->query(
            "SELECT
                DATE_FORMAT(created_at, '%Y-%m') AS month_key,
                COUNT(*) AS total
             FROM bookings
             WHERE created_at >= DATE_FORMAT(
                DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
                '%Y-%m-01'
             )
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month_key ASC"
        );

        $activityRows = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

        $activityLookup = [];

        foreach ($activityRows as $row) {
            $activityLookup[$row['month_key']] = (int)$row['total'];
        }

        for ($offset = 5; $offset >= 0; $offset--) {
            $date = new DateTimeImmutable(
                'first day of this month'
            );

            $date = $date->modify("-{$offset} months");
            $key = $date->format('Y-m');

            $monthlyActivity[] = [
                'month' => $date->format('M'),
                'key' => $key,
                'count' => $activityLookup[$key] ?? 0,
            ];
        }

        $activityStartSql = $activityStart->format('Y-m-d H:i:s');
        $activityEndSql = $activityEnd->format('Y-m-d H:i:s');
        $activityKeySql = $activityPeriod === 'year'
            ? "DATE_FORMAT(created_at, '%Y-%m')"
            : 'DATE(created_at)';
        $activityStmt = $pdo->prepare(
            "SELECT {$activityKeySql} AS period_key, COUNT(*) AS total
             FROM bookings
             WHERE created_at >= :start AND created_at < :end
             GROUP BY period_key
             ORDER BY period_key ASC"
        );
        $activityStmt->execute(['start' => $activityStartSql, 'end' => $activityEndSql]);
        $activityLookup = [];
        foreach ($activityStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $activityLookup[(string)$row['period_key']] = (int)$row['total'];
        }

        $periodCursor = $activityStart;
        $periodLimit = $activityPeriod === 'week' ? 7 : ($activityPeriod === 'month' ? (int)$activityStart->format('t') : 12);
        for ($index = 0; $index < $periodLimit; $index++) {
            $periodDate = $activityPeriod === 'year' ? $activityStart->modify('+' . $index . ' months') : $periodCursor;
            $periodKey = $activityPeriod === 'year' ? $periodDate->format('Y-m') : $periodDate->format('Y-m-d');
            $activity[] = [
                'label' => $activityPeriod === 'year' ? $periodDate->format('M') : ($activityPeriod === 'week' ? $periodDate->format('D') : $periodDate->format('j')),
                'key' => $periodKey,
                'count' => $activityLookup[$periodKey] ?? 0,
            ];
            if ($activityPeriod !== 'year') {
                $periodCursor = $periodCursor->modify('+1 day');
            }
        }

        $periodSummaryStmt = $pdo->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
                    COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
                    COALESCE(SUM(status = 'completed'), 0) AS completed,
                    COALESCE(SUM(status = 'rejected'), 0) AS rejected,
                    COALESCE(SUM(CASE WHEN status NOT IN ('cancelled','rejected') THEN total_amount ELSE 0 END), 0) AS revenue
             FROM bookings
             WHERE created_at >= :start AND created_at < :end"
        );
        $periodSummaryStmt->execute(['start' => $activityStartSql, 'end' => $activityEndSql]);
        $periodStats = $periodSummaryStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach (array_keys($periodBookings) as $key) {
            $periodBookings[$key] = $key === 'revenue'
                ? (float)($periodStats[$key] ?? 0)
                : (int)($periodStats[$key] ?? 0);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CUSTOMER COUNT
    |--------------------------------------------------------------------------
    | Prefer users, then customers. If neither exists, count unique
    | customer emails from bookings.
    |--------------------------------------------------------------------------
    */

    $customerCount = 0;
    $customerSource = 'booking_emails';

    if (tableExists($pdo, 'users')) {
        $userColumns = getColumns($pdo, 'users');

        if (hasColumn($userColumns, 'id')) {
            $customerCount = safeCount(
                $pdo,
                'SELECT COUNT(*) FROM users'
            );

            $customerSource = 'users';
        }
    } elseif (tableExists($pdo, 'customers')) {
        $customerColumns = getColumns($pdo, 'customers');

        if (hasColumn($customerColumns, 'id')) {
            $customerCount = safeCount(
                $pdo,
                'SELECT COUNT(*) FROM customers'
            );

            $customerSource = 'customers';
        }
    } elseif (tableExists($pdo, 'bookings')) {
        $customerCount = safeCount(
            $pdo,
            "SELECT COUNT(DISTINCT client_email)
             FROM bookings
             WHERE client_email <> ''"
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE STATISTICS
    |--------------------------------------------------------------------------
    | Supports the known is_active column and a status column if present.
    |--------------------------------------------------------------------------
    */

    $serviceStats = [
        'total' => 0,
        'published' => 0,
        'draft' => 0,
        'unpublished' => 0,
        'available' => tableExists($pdo, 'services'),
    ];

    if ($serviceStats['available']) {
        $serviceColumns = getColumns($pdo, 'services');

        if (hasColumn($serviceColumns, 'id')) {
            $serviceStats['total'] = safeCount(
                $pdo,
                'SELECT COUNT(*) FROM services'
            );

            if (hasColumn($serviceColumns, 'status')) {
                $serviceStatusStmt = $pdo->query(
                    "SELECT
                        COALESCE(SUM(status = 'published'), 0) AS published,
                        COALESCE(SUM(status = 'draft'), 0) AS draft,
                        COALESCE(SUM(status = 'unpublished'), 0) AS unpublished
                     FROM services"
                );

                $serviceStatus = $serviceStatusStmt->fetch(PDO::FETCH_ASSOC) ?: [];

                $serviceStats['published'] = (int)($serviceStatus['published'] ?? 0);
                $serviceStats['draft'] = (int)($serviceStatus['draft'] ?? 0);
                $serviceStats['unpublished'] = (int)($serviceStatus['unpublished'] ?? 0);
            } elseif (hasColumn($serviceColumns, 'is_active')) {
                $serviceStats['published'] = safeCount(
                    $pdo,
                    'SELECT COUNT(*) FROM services WHERE is_active = 1'
                );

                $serviceStats['unpublished'] =
                    $serviceStats['total'] - $serviceStats['published'];
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    dashboardResponse(200, [
        'ok' => true,
        'profile' => [
            'name' => $admin['full_name'],
            'email' => $admin['email'],
            'role' => $admin['role'],
        ],
        'bookings' => $bookingStats,
        'customers' => [
            'total' => $customerCount,
            'source' => $customerSource,
        ],
        'services' => $serviceStats,
        'monthlyActivity' => $monthlyActivity,
        'activity' => $activity,
        'activityPeriod' => $activityPeriod,
        'activityPeriodLabel' => $activityPeriodLabel,
        'periodBookings' => $periodBookings,
        'recentBookings' => $recentBookings,
        'generatedAt' => date(DATE_ATOM),
    ]);

} catch (Throwable $error) {
    error_log('[Isla Admin Dashboard] ' . $error->getMessage());

    dashboardResponse(500, [
        'ok' => false,
        'message' => 'Unable to load dashboard data. Check the PHP error log.',
    ]);
}
