<?php
declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — CUSTOMER PROFILE API
   File: api/profile.php

   New file in the existing api/ folder. It exists because
   My_profile.js stored the customer's name, email, phone and
   location only in localStorage, so a profile edit was lost on
   another device and never reached the database.

   GET  ?load=1 -> the signed-in customer's profile from MySQL
   POST action=update -> save name / phone / location

   The email is the login identity and is not changed here; the
   account id always comes from the session, never from the client.
============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

function pfJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function pfUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || empty($user['id'])) {
        return null;
    }
    return $user;
}

function pfText($value, int $max): string
{
    $text = trim((string)$value);
    $text = preg_replace('/\s+/u', ' ', $text) ?? '';
    return mb_substr($text, 0, $max);
}

$user = pfUser();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user === null) {
        pfJson(200, [
            'success'    => true,
            'signed_in'  => false,
            'message'    => 'Sign in to view your profile.',
            'profile'    => null,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    try {
        $pdo = islaDatabase();
        $stmt = $pdo->prepare(
            "SELECT id, full_name, email, phone, profile_image, created_at
             FROM users
             WHERE id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => (int)$user['id']]);
        $row = $stmt->fetch();

        if (!$row) {
            pfJson(404, ['success' => false, 'message' => 'Your account could not be found.']);
        }

        /* the address lives in the user_settings key/value table */
        $addressStmt = $pdo->prepare(
            "SELECT setting_value FROM user_settings
             WHERE user_id = :id AND setting_key = 'address'
             LIMIT 1"
        );
        $addressStmt->execute(['id' => (int)$user['id']]);
        $address = (string)($addressStmt->fetchColumn() ?: '');
        $prefsStmt = $pdo->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :id AND setting_key IN ('notification_preferences','privacy_preferences')");
        $prefsStmt->execute(['id' => (int)$user['id']]);
        $preferences = [];
        foreach ($prefsStmt->fetchAll(PDO::FETCH_ASSOC) as $prefRow) {
            $preferences[$prefRow['setting_key']] = json_decode((string)$prefRow['setting_value'], true) ?: [];
        }

        $counts = $pdo->prepare(
            "SELECT COUNT(CASE WHEN m.sender_type = 'customer' THEN 1 END) AS sent,
                    COUNT(CASE WHEN m.sender_type = 'admin' THEN 1 END) AS replies
             FROM message_threads t JOIN messages m ON m.thread_id = t.id
             WHERE t.user_id = ?"
        );
        $counts->execute([(int)$user['id']]);
        $activity = $counts->fetch();
        pfJson(200, [
            'success'   => true,
            'signed_in' => true,
            'message'   => 'Profile loaded.',
            'profile'   => [
                'id'       => (int)$row['id'],
                'name'     => (string)($row['full_name'] ?? ''),
                'email'    => (string)($row['email'] ?? ''),
                'phone'    => (string)($row['phone'] ?? ''),
                'location' => $address,
                'photo'    => !empty($row['profile_image']) ? BASE_URL . ltrim((string)$row['profile_image'], '/') : '',
                'joined'   => (string)($row['created_at'] ?? ''),
                'messagesSent' => (int)$activity['sent'],
                'adminReplies' => (int)$activity['replies'],
                'notifications' => array_merge([
                    'emailNotifications' => true,
                    'smsNotifications' => false,
                    'pushNotifications' => true,
                    'marketingNotifications' => false,
                ], $preferences['notification_preferences'] ?? []),
                'privacy' => $preferences['privacy_preferences'] ?? [],
            ],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        error_log('Isla De Amor profile read error: ' . $error->getMessage());
        pfJson(503, [
            'success' => false,
            'message' => 'Your profile could not be loaded. Please try again.',
        ]);
    }
}

/* ------------------------------------------------------------
   POST — save profile
------------------------------------------------------------ */
if ($user === null) {
    pfJson(401, ['success' => false, 'message' => 'Please sign in first.']);
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!is_string($sessionToken) || $sessionToken === ''
    || !is_string($requestToken) || $requestToken === ''
    || !hash_equals($sessionToken, $requestToken)) {
    pfJson(419, [
        'success' => false,
        'message' => 'Your session has expired. Please refresh the page and try again.',
    ]);
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'photo') {
    if (!isset($_FILES['photo']) || !is_array($_FILES['photo'])) pfJson(422, ['success'=>false,'message'=>'Choose a photo first.']);
    $upload=$_FILES['photo'];
    if (($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name']??''))) pfJson(422,['success'=>false,'message'=>'The photo upload failed.']);
    if ((int)($upload['size']??0)>3*1024*1024) pfJson(422,['success'=>false,'message'=>'Choose an image smaller than 3 MB.']);
    $info=@getimagesize((string)$upload['tmp_name']);
    if (!$info || !in_array($info['mime']??'',['image/jpeg','image/png','image/webp'],true)) pfJson(422,['success'=>false,'message'=>'Only JPG, PNG, or WEBP images are allowed.']);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']];
    $dir=dirname(__DIR__).'/uploads/profiles';
    if (!is_dir($dir) && !mkdir($dir,0750,true)) pfJson(503,['success'=>false,'message'=>'Photo storage is unavailable.']);
    $filename='u'.(int)$user['id'].'_'.bin2hex(random_bytes(16)).'.'.$ext;
    $target=$dir.'/'.$filename;
    if (!move_uploaded_file((string)$upload['tmp_name'],$target)) pfJson(503,['success'=>false,'message'=>'Could not store your photo.']);
    try {
        $pdo=islaDatabase();
        $oldStmt=$pdo->prepare('SELECT profile_image FROM users WHERE id=?');$oldStmt->execute([(int)$user['id']]);$old=(string)$oldStmt->fetchColumn();
        $relative='uploads/profiles/'.$filename;
        $update=$pdo->prepare('UPDATE users SET profile_image=? WHERE id=?');$update->execute([$relative,(int)$user['id']]);
        $url=BASE_URL.$relative;
        pfJson(200,['success'=>true,'message'=>'Profile photo updated.','photo'=>$url]);
    } catch (Throwable $error) {
        @unlink($target);
        error_log('Isla De Amor profile photo write error: ' . $error->getMessage());
        pfJson(503, [
            'success' => false,
            'message' => 'Your profile photo could not be saved. Please try again.',
        ]);
    }
}

if ($action !== 'update') {
    pfJson(400, ['success' => false, 'message' => 'Unknown action.']);
}

$name     = pfText($_POST['name'] ?? '', 120);
$phone    = pfText($_POST['phone'] ?? '', 40);
$location = pfText($_POST['location'] ?? '', 190);

if ($name === '') {
    pfJson(422, ['success' => false, 'message' => 'Please enter your full name.']);
}

if ($phone !== '' && !preg_match('/^[0-9+\-\s().]{5,40}$/', $phone)) {
    pfJson(422, ['success' => false, 'message' => 'Please enter a valid phone number.']);
}

try {
    $pdo = islaDatabase();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "UPDATE users SET full_name = :name, phone = :phone WHERE id = :id"
    );
    $stmt->execute(['name' => $name, 'phone' => $phone, 'id' => (int)$user['id']]);

    $currentPassword = (string)($_POST['currentPassword'] ?? '');
    $newPassword = (string)($_POST['newPassword'] ?? '');
    if ($newPassword !== '') {
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $pdo->rollBack();
            pfJson(422, ['success' => false, 'message' => 'New password must contain 8 to 72 characters.']);
        }
        $passwordStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $passwordStmt->execute(['id' => (int)$user['id']]);
        $storedHash = (string)$passwordStmt->fetchColumn();
        if ($currentPassword === '' || !password_verify($currentPassword, $storedHash)) {
            $pdo->rollBack();
            pfJson(422, ['success' => false, 'message' => 'Your current password is incorrect.']);
        }
        $updatePassword = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $updatePassword->execute(['hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => (int)$user['id']]);
    }

    /* the address and preferences are stored in user_settings */
    $addressStmt = $pdo->prepare(
        "INSERT INTO user_settings (user_id, setting_key, setting_value)
         VALUES (:id, 'address', :value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $addressStmt->execute(['id' => (int)$user['id'], 'value' => $location]);

    foreach (['notifications' => 'notification_preferences', 'privacy' => 'privacy_preferences'] as $inputKey => $settingKey) {
        if (isset($_POST[$inputKey])) {
            $decoded = json_decode((string)$_POST[$inputKey], true);
            if (!is_array($decoded)) {
                $pdo->rollBack();
                pfJson(422, ['success' => false, 'message' => 'Invalid settings preferences.']);
            }
            if ($inputKey === 'notifications') {
                $allowedPreferences = [
                    'emailNotifications',
                    'smsNotifications',
                    'pushNotifications',
                    'marketingNotifications',
                ];
                foreach ($decoded as $key => $value) {
                    if (!in_array($key, $allowedPreferences, true) || !is_bool($value)) {
                        $pdo->rollBack();
                        pfJson(422, ['success' => false, 'message' => 'Invalid notification preference.']);
                    }
                }
                $decoded = array_merge([
                    'emailNotifications' => true,
                    'smsNotifications' => false,
                    'pushNotifications' => true,
                    'marketingNotifications' => false,
                ], $decoded);
            }
            $prefStmt = $pdo->prepare("INSERT INTO user_settings (user_id, setting_key, setting_value) VALUES (:id, :key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $prefStmt->execute(['id' => (int)$user['id'], 'key' => $settingKey, 'value' => json_encode($decoded, JSON_UNESCAPED_UNICODE)]);
        }
    }
    $pdo->commit();

    /* keep the session copy in step so the header shows the new name */
    $_SESSION['user']['full_name'] = $name;
    $_SESSION['user']['name'] = $name;

    pfJson(200, [
        'success' => true,
        'message' => 'Your profile has been updated.',
        'data'    => [
            'name'     => $name,
            'phone'    => $phone,
            'location' => $location,
        ],
    ]);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Isla De Amor profile write error: ' . $error->getMessage());
    pfJson(503, [
        'success' => false,
        'message' => 'Your profile could not be saved. Please try again.',
    ]);
}
