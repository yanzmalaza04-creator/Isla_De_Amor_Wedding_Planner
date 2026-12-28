<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/admin.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function anJson(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$admin = $_SESSION['admin'] ?? null;
$adminId = (int)(is_array($admin) ? ($admin['id'] ?? 0) : 0);
$role = strtolower((string)(is_array($admin) ? ($admin['role'] ?? '') : ''));

if ($adminId < 1 || !in_array($role, ['owner', 'admin'], true)) {
    anJson(401, ['success' => false, 'message' => 'Admin authentication required.']);
}

try {
    $pdo = islaDatabase();
    $visibility = '(admin_id IS NULL OR admin_id = ?)';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $view = (string)($_GET['view'] ?? 'inbox');
        if (!in_array($view, ['inbox', 'archived'], true)) {
            anJson(400, ['success' => false, 'message' => 'Invalid notification view.']);
        }

        $archiveFilter = $view === 'archived' ? 'is_archived = 1' : 'is_archived = 0';
        $stmt = $pdo->prepare(
            "SELECT id, title, body, type, booking_id, booking_code, link,
                    is_read, is_archived, created_at
             FROM admin_notifications
             WHERE {$visibility} AND {$archiveFilter} AND type <> 'invitation'
             ORDER BY id DESC
             LIMIT 30"
        );
        $stmt->execute([$adminId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $unreadStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM admin_notifications
            WHERE is_read = 0 AND is_archived = 0 AND {$visibility}
              AND type <> 'invitation'"
        );
        $unreadStmt->execute([$adminId]);

        $counts = [
            'bookings' => (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn(),
            'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status IN ('active', 'vip')")->fetchColumn(),
            'messages' => (int)$pdo->query(
                "SELECT COUNT(*)
                 FROM messages m
                 INNER JOIN message_threads t ON t.id = m.thread_id
                 WHERE m.sender_type = 'customer'
                   AND m.is_read = 0
                   AND t.status <> 'archived'"
            )->fetchColumn(),
            'payments' => (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn(),
        ];

        $notificationsEnabled = ($_SESSION['admin_notifications'] ?? 'Enabled') === 'Enabled';
        $unreadCount = (int)$unreadStmt->fetchColumn();
        if (!$notificationsEnabled) {
            $counts = array_fill_keys(array_keys($counts), 0);
        }

        anJson(200, [
            'success' => true,
            'account_id' => $adminId,
            'notifications' => $notificationsEnabled ? $rows : [],
            'unread' => $notificationsEnabled ? $unreadCount : 0,
            'counts' => $counts,
            'notifications_enabled' => $notificationsEnabled,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        anJson(405, ['success' => false, 'message' => 'Method not allowed.']);
    }

    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    $requestToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
        anJson(419, ['success' => false, 'message' => 'Security token expired.']);
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'read_all') {
        $stmt = $pdo->prepare(
            "UPDATE admin_notifications
             SET is_read = 1, read_at = NOW()
             WHERE is_read = 0 AND is_archived = 0 AND {$visibility}"
        );
        $stmt->execute([$adminId]);
        anJson(200, ['success' => true]);
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        anJson(422, ['success' => false, 'message' => 'A valid notification is required.']);
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare(
            "DELETE FROM admin_notifications WHERE id = ? AND {$visibility}"
        );
        $stmt->execute([$id, $adminId]);
        if ($stmt->rowCount() < 1) {
            anJson(404, ['success' => false, 'message' => 'Notification not found.']);
        }
        anJson(200, ['success' => true]);
    }

    $updates = [
        'read' => 'UPDATE admin_notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND ' . $visibility,
        'archive' => 'UPDATE admin_notifications SET is_archived = 1, is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = ? AND is_archived = 0 AND ' . $visibility,
        'restore' => 'UPDATE admin_notifications SET is_archived = 0 WHERE id = ? AND is_archived = 1 AND ' . $visibility,
    ];

    if (!isset($updates[$action])) {
        anJson(400, ['success' => false, 'message' => 'Invalid action.']);
    }

    $stmt = $pdo->prepare($updates[$action]);
    $stmt->execute([$id, $adminId]);
    if ($stmt->rowCount() < 1) {
        $exists = $pdo->prepare(
            "SELECT id FROM admin_notifications WHERE id = ? AND {$visibility} LIMIT 1"
        );
        $exists->execute([$id, $adminId]);
        if (!$exists->fetchColumn()) {
            anJson(404, ['success' => false, 'message' => 'Notification not found.']);
        }
        if ($action === 'archive' || $action === 'restore') {
            anJson(409, ['success' => false, 'message' => 'Notification is already in that state.']);
        }
    }

    anJson(200, ['success' => true]);
} catch (Throwable $error) {
    error_log('admin notifications API: ' . $error->getMessage());
    anJson(503, ['success' => false, 'message' => 'Notifications are temporarily unavailable.']);
}
