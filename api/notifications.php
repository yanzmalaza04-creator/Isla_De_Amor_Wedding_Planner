<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/session.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function customerNotificationsJson(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = $_SESSION['user'] ?? null;
$userId = (int)(is_array($user) ? ($user['id'] ?? 0) : 0);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($userId < 1) {
        customerNotificationsJson(200, [
            'success' => true,
            'signed_in' => false,
            'notifications' => [],
            'unread' => 0,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    $view = (string)($_GET['view'] ?? 'inbox');
    if (!in_array($view, ['inbox', 'archived'], true)) {
        customerNotificationsJson(400, [
            'success' => false,
            'message' => 'Invalid notification view.',
        ]);
    }

    try {
        $pdo = islaDatabase();
        $preferenceStmt = $pdo->prepare(
            "SELECT setting_value FROM user_settings
             WHERE user_id = :user_id AND setting_key = 'notification_preferences'
             LIMIT 1"
        );
        $preferenceStmt->execute(['user_id' => $userId]);
        $savedPreferences = json_decode((string)($preferenceStmt->fetchColumn() ?: ''), true);
        $pushEnabled = !is_array($savedPreferences) || !array_key_exists('pushNotifications', $savedPreferences)
            ? true
            : $savedPreferences['pushNotifications'] === true;

        // Keep stored notifications intact; this preference only hides them from
        // the user's live notification center until push notifications are re-enabled.
        if (!$pushEnabled) {
            customerNotificationsJson(200, [
                'success' => true,
                'signed_in' => true,
                'notifications' => [],
                'unread' => 0,
                'push_enabled' => false,
                'csrf_token' => $_SESSION['csrf_token'],
            ]);
        }

        $archiveFilter = $view === 'archived' ? 'is_archived = 1' : 'is_archived = 0';
        $stmt = $pdo->prepare(
            "SELECT id, title, body, type, link, is_read, is_archived, created_at
             FROM notifications
             WHERE user_id = :user_id AND {$archiveFilter}
             ORDER BY id DESC
             LIMIT 50"
        );
        $stmt->execute(['user_id' => $userId]);

        $unreadStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM notifications
             WHERE user_id = :user_id AND is_read = 0 AND is_archived = 0'
        );
        $unreadStmt->execute(['user_id' => $userId]);
        $notifications = array_map(
            static function (array $notification): array {
                if (($notification['type'] ?? '') === 'invitation_rsvp') {
                    $notification['link'] = 'Wedding_Invitation_RSVP.php?manage=1';
                }
                return $notification;
            },
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );

        customerNotificationsJson(200, [
            'success' => true,
            'signed_in' => true,
            'notifications' => $notifications,
            'unread' => (int)$unreadStmt->fetchColumn(),
            'push_enabled' => true,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        error_log('Customer notifications read error: ' . $error->getMessage());
        customerNotificationsJson(503, [
            'success' => false,
            'message' => 'Notifications are temporarily unavailable.',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    customerNotificationsJson(405, [
        'success' => false,
        'message' => 'Method not allowed.',
    ]);
}

if ($userId < 1) {
    customerNotificationsJson(401, [
        'success' => false,
        'message' => 'Please sign in first.',
    ]);
}

$sessionToken = (string)($_SESSION['csrf_token'] ?? '');
$requestToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
    customerNotificationsJson(419, [
        'success' => false,
        'message' => 'Your session has expired. Please refresh the page and try again.',
    ]);
}

$action = (string)($_POST['action'] ?? '');

try {
    $pdo = islaDatabase();
    if ($action === 'read_all') {
        $stmt = $pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE user_id = :user_id AND is_read = 0 AND is_archived = 0'
        );
        $stmt->execute(['user_id' => $userId]);
        customerNotificationsJson(200, ['success' => true]);
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        customerNotificationsJson(422, [
            'success' => false,
            'message' => 'A valid notification is required.',
        ]);
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare(
            'DELETE FROM notifications WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        if ($stmt->rowCount() < 1) {
            customerNotificationsJson(404, [
                'success' => false,
                'message' => 'Notification not found.',
            ]);
        }
        customerNotificationsJson(200, ['success' => true]);
    }

    $updates = [
        'read' => 'UPDATE notifications SET is_read = 1, read_at = NOW()
                   WHERE id = :id AND user_id = :user_id',
        'archive' => 'UPDATE notifications
                      SET is_archived = 1, is_read = 1, read_at = COALESCE(read_at, NOW())
                      WHERE id = :id AND user_id = :user_id AND is_archived = 0',
        'restore' => 'UPDATE notifications SET is_archived = 0
                      WHERE id = :id AND user_id = :user_id AND is_archived = 1',
    ];
    if (!isset($updates[$action])) {
        customerNotificationsJson(400, [
            'success' => false,
            'message' => 'Invalid action.',
        ]);
    }

    $stmt = $pdo->prepare($updates[$action]);
    $stmt->execute(['id' => $id, 'user_id' => $userId]);
    if ($stmt->rowCount() < 1) {
        $exists = $pdo->prepare(
            'SELECT is_archived FROM notifications
             WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $exists->execute(['id' => $id, 'user_id' => $userId]);
        $archived = $exists->fetchColumn();
        if ($archived === false) {
            customerNotificationsJson(404, [
                'success' => false,
                'message' => 'Notification not found.',
            ]);
        }
        if ($action === 'archive' || $action === 'restore') {
            customerNotificationsJson(409, [
                'success' => false,
                'message' => 'Notification is already in that state.',
            ]);
        }
    }

    customerNotificationsJson(200, ['success' => true]);
} catch (Throwable $error) {
    error_log('Customer notifications action error: ' . $error->getMessage());
    customerNotificationsJson(503, [
        'success' => false,
        'message' => 'The notification action could not be completed.',
    ]);
}
