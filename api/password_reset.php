<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/session.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/reset_mail.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

function resetReply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') resetReply(405, ['success'=>false, 'message'=>'Method not allowed.']);
$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) resetReply(400, ['success'=>false, 'message'=>'Invalid request.']);
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrf) || empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
    resetReply(403, ['success'=>false, 'message'=>'Your session expired. Refresh the page and try again.']);
}
$action = (string)($input['action'] ?? '');
try {
    $pdo = app_db();
    if ($action === 'request') {
        $email = strtolower(trim((string)($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) resetReply(422, ['success'=>false, 'message'=>'Enter a valid email address.']);
        try { $config = resetMailConfig(); } catch (Throwable $e) {
            resetReply(503, ['success'=>false, 'message'=>'Password reset email is unavailable. Please contact us.']);
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $scopes = [hash('sha256', 'ip:' . $ip) => 10, hash('sha256', 'email:' . $email) => 3];
        ksort($scopes);
        $pdo->beginTransaction();
        $increment = $pdo->prepare("INSERT INTO password_reset_limits (scope_hash,attempts,window_started_at) VALUES (?,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts=IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 1 HOUR,1,attempts+1), window_started_at=IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 1 HOUR,UTC_TIMESTAMP(),window_started_at)");
        $count = $pdo->prepare('SELECT attempts FROM password_reset_limits WHERE scope_hash = ?');
        $allowed = true;
        foreach ($scopes as $scope => $limit) {
            $increment->execute([$scope]); $count->execute([$scope]);
            if ((int)$count->fetchColumn() > $limit) $allowed = false;
        }
        $pdo->commit();
        if ($allowed) {
            $userStmt = $pdo->prepare("SELECT id, email, password_hash FROM users WHERE email=? AND status IN ('active','vip') LIMIT 1");
            $userStmt->execute([$email]); $user = $userStmt->fetch();
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256', $token);
                $pdo->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,account_fingerprint,expires_at) VALUES (?,?,?,UTC_TIMESTAMP() + INTERVAL 30 MINUTE)')->execute([(int)$user['id'], $hash, hash('sha256', (string)$user['password_hash'] . "\n" . strtolower((string)$user['email']))]);
                try { sendResetMail($config, (string)$user['email'], $token); }
                catch (Throwable $e) {
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE token_hash=?')->execute([$hash]);
                    error_log('Password reset email delivery failed.');
                }
            }
        }
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM password_reset_tokens WHERE expires_at < UTC_TIMESTAMP() LIMIT 100');
            $pdo->exec('DELETE FROM password_reset_limits WHERE window_started_at < UTC_TIMESTAMP() - INTERVAL 2 HOUR LIMIT 100');
        }
        resetReply(200, ['success'=>true, 'message'=>'If an active account exists for that email, a reset link will be sent.']);
    }
    if ($action === 'reset') {
        $token = (string)($input['token'] ?? '');
        $password = (string)($input['password'] ?? '');
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) resetReply(422, ['success'=>false, 'message'=>'This reset link is invalid or expired.']);
        if (strlen($password) < 8 || strlen($password) > 72) resetReply(422, ['success'=>false, 'message'=>'Use a password between 8 and 72 characters.']);
        $pdo->beginTransaction();
        $find = $pdo->prepare("SELECT t.user_id, t.account_fingerprint, u.password_hash, u.email FROM password_reset_tokens t INNER JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND u.status IN ('active','vip') LIMIT 1 FOR UPDATE");
        $find->execute([hash('sha256', $token)]); $resetUser = $find->fetch();
        if (!$resetUser || !hash_equals((string)$resetUser['account_fingerprint'], hash('sha256', (string)$resetUser['password_hash'] . "\n" . strtolower((string)$resetUser['email'])))) {
            $pdo->rollBack(); resetReply(422, ['success'=>false, 'message'=>'This reset link is invalid or expired.']);
        }
        $userId = (int)$resetUser['user_id'];
        $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), (int)$userId]);
        $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id=?')->execute([(int)$userId]);
        $pdo->prepare('INSERT INTO password_reset_versions (user_id,version) VALUES (?,1) ON DUPLICATE KEY UPDATE version=version+1')->execute([(int)$userId]);
        $pdo->commit();
        resetReply(200, ['success'=>true, 'message'=>'Your password has been reset. You can now sign in.']);
    }
    resetReply(400, ['success'=>false, 'message'=>'Invalid request.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Password reset error: ' . $e->getMessage());
    resetReply(503, ['success'=>false, 'message'=>'Password reset is temporarily unavailable. Please try again later.']);
}
