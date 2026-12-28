<?php
declare(strict_types=1);

/* ============================================================
   ISLA DE AMOR — WEDDING INVITATION + RSVP API
   File: api/invitations.php

   New file in the existing api/ folder. It exists because
   Wedding_Invitation.js kept the invitation and every RSVP in
   localStorage, so a guest's response never reached the couple's
   account and the invitation vanished on another device. The
   `invitations` and `invitation_rsvps` tables already existed and
   were empty.

   GET  ?load=1              -> the signed-in customer's invitation + RSVPs
   GET  ?public=TOKEN        -> a published invitation for a guest
   POST action=save          -> create/update the customer's invitation
   POST action=publish       -> publish / unpublish
   POST action=rsvp          -> guest RSVP (public, token-scoped)
   POST action=delete_rsvp   -> organizer deletes own invitation RSVP
============================================================ */

require_once dirname(__DIR__) . '/config/session.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

function ivJson(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ivUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || empty($user['id'])) {
        return null;
    }
    return $user;
}

function ivText(mixed $value, int $max): string
{
    $text = trim((string)$value);
    $text = preg_replace('/\s+/u', ' ', $text) ?? '';
    return mb_substr($text, 0, $max);
}

function ivOwnedMusicPath(int $userId, string $musicUrl): ?string
{
    if ($musicUrl === '') return null;
    $publicPath = parse_url($musicUrl, PHP_URL_PATH);
    if (!is_string($publicPath)) return null;
    $base = rtrim(BASE_PATH, '/') . '/';
    if (strpos($publicPath, $base) !== 0) return null;
    $relative = substr($publicPath, strlen($base));
    $pattern = '#\\Auploads/invitation-music-u' . $userId . '-[a-f0-9]{32}\\.(?:mp3|ogg|m4a|aac|wav)\\z#';
    if (!preg_match($pattern, $relative)) return null;
    return app_path($relative);
}

function ivRemoveOwnedMusic(int $userId, string $musicUrl): void
{
    $path = ivOwnedMusicPath($userId, $musicUrl);
    if ($path !== null && is_file($path)) @unlink($path);
}

function ivRsvpRows(PDO $pdo, int $invitationId): array
{
    $stmt = $pdo->prepare(
        "SELECT id, guest_name, guest_email, attendance, guest_count, message, created_at
         FROM invitation_rsvps
         WHERE invitation_id = :id
         ORDER BY created_at DESC, id DESC"
    );
    $stmt->execute(['id' => $invitationId]);

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            'id'         => (int)$row['id'],
            'name'       => (string)$row['guest_name'],
            'email'      => (string)$row['guest_email'],
            'attendance' => ucfirst((string)$row['attendance']),
            'guests'     => (int)$row['guest_count'],
            'message'    => (string)($row['message'] ?? ''),
            'createdAt'  => (string)$row['created_at'],
        ];
    }
    return $rows;
}

function ivPayload(array $row, array $rsvps): array
{
    $decoded = json_decode((string)$row['payload'], true);
    $data = is_array($decoded) ? $decoded : [];

    /* the stored payload is the editor's own shape; the columns are the
       authoritative summary and win where both exist */
    $data['brideName']   = (string)($row['bride_name'] ?? ($data['brideName'] ?? ''));
    $data['groomName']   = (string)($row['groom_name'] ?? ($data['groomName'] ?? ''));
    $data['weddingDate'] = (string)($row['wedding_date'] ?? ($data['weddingDate'] ?? ''));
    $data['venue']       = (string)($row['venue_name'] ?? ($data['venue'] ?? ''));
    $data['publicToken'] = (string)$row['public_token'];
    $data['isPublished'] = (int)$row['is_published'] === 1;
    $data['rsvps']       = $rsvps;

    return $data;
}

$user = ivUser();

/* ------------------------------------------------------------
   GET
------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    /* public guest view — token scoped, published only */
    $publicToken = trim((string)($_GET['token'] ?? ($_GET['public'] ?? '')));
    if ($publicToken !== '') {
        try {
            $pdo = islaDatabase();
            $stmt = $pdo->prepare(
                "SELECT * FROM invitations
                 WHERE public_token = :token AND is_published = 1
                 LIMIT 1"
            );
            $stmt->execute(['token' => $publicToken]);
            $row = $stmt->fetch();

            if (!$row) {
                ivJson(404, [
                    'success' => false,
                    'message' => 'This invitation is not available.',
                ]);
            }

            ivJson(200, [
                'success'    => true,
                'message'    => 'Invitation loaded.',
                'invitation' => ivPayload($row, []), // Public visitors never receive other guests' RSVP details.
            ]);
        } catch (Throwable $error) {
            error_log('Isla De Amor invitation public read error: ' . $error->getMessage());
            ivJson(503, ['success' => false, 'message' => 'This invitation could not be loaded.']);
        }
    }

    if ($user === null) {
        ivJson(200, [
            'success'    => true,
            'signed_in'  => false,
            'message'    => 'Sign in to create your invitation.',
            'invitation' => null,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    }

    try {
        $pdo = islaDatabase();
        $stmt = $pdo->prepare(
            "SELECT * FROM invitations WHERE user_id = :id ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['id' => (int)$user['id']]);
        $row = $stmt->fetch();

        ivJson(200, [
            'success'    => true,
            'signed_in'  => true,
            'user_id'    => (int)$user['id'],
            'message'    => $row ? 'Invitation loaded.' : 'No invitation yet.',
            'invitation' => $row ? ivPayload($row, ivRsvpRows($pdo, (int)$row['id'])) : null,
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
    } catch (Throwable $error) {
        error_log('Isla De Amor invitation read error: ' . $error->getMessage());
        ivJson(503, [
            'success' => false,
            'message' => 'Your invitation could not be loaded. Please try again.',
        ]);
    }
}

/* ------------------------------------------------------------
   POST
------------------------------------------------------------ */
$action = (string)($_POST['action'] ?? '');

/* guest RSVP is public: it is authorised by the invitation token, not a session */
if ($action === 'rsvp') {
    $token = trim((string)($_POST['token'] ?? ''));
    $name  = ivText($_POST['name'] ?? '', 150);
    $email = strtolower(ivText($_POST['email'] ?? '', 190));
    $attendance = strtolower(ivText($_POST['attendance'] ?? '', 20));
    $guests = filter_var($_POST['guests'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
    $message = ivText($_POST['message'] ?? '', 1000);

    if ($token === '') {
        ivJson(422, ['success' => false, 'message' => 'This invitation link is not valid.']);
    }
    if ($name === '' || $email === '') {
        ivJson(422, ['success' => false, 'message' => 'Please enter your name and email.']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ivJson(422, ['success' => false, 'message' => 'Please enter a valid email address.']);
    }
    if (!in_array($attendance, ['accepted', 'declined', 'maybe'], true)) {
        ivJson(422, ['success' => false, 'message' => 'Please choose whether you can attend.']);
    }
    if ($guests === false || $guests === null) {
        $guests = 1;
    }

    try {
        $pdo = islaDatabase();
        $stmt = $pdo->prepare(
            "SELECT id, user_id FROM invitations WHERE public_token = :token AND is_published = 1 LIMIT 1"
        );
        $stmt->execute(['token' => $token]);
        $invitationRow = $stmt->fetch();
        $invitationId = $invitationRow['id'] ?? null;

        if (!$invitationId) {
            ivJson(404, ['success' => false, 'message' => 'This invitation is not available.']);
        }

        $pdo->beginTransaction();

        /* one response per guest email per invitation */
        $upsert = $pdo->prepare(
            "INSERT INTO invitation_rsvps
                (invitation_id, guest_name, guest_email, attendance, guest_count, message)
             VALUES (:invitation_id, :name, :email, :attendance, :guests, :message)
             ON DUPLICATE KEY UPDATE
                guest_name = VALUES(guest_name),
                attendance = VALUES(attendance),
                guest_count = VALUES(guest_count),
                message = VALUES(message)"
        );
        $upsert->execute([
            'invitation_id' => (int)$invitationId,
            'name'          => $name,
            'email'         => $email,
            'attendance'    => $attendance,
            'guests'        => (int)$guests,
            'message'       => $message,
        ]);

        // Notify the invitation owner in the existing in-app notifications table.
        if (!empty($invitationRow['user_id'])) {
            $notify = $pdo->prepare(
                "INSERT INTO notifications (user_id, title, body, type, link)
                 VALUES (:user_id, :title, :body, 'invitation_rsvp', :link)"
            );
            $notify->execute([
                'user_id' => (int)$invitationRow['user_id'],
                'title' => 'New wedding RSVP',
                'body' => $name . ' ' . $attendance . ' your wedding invitation.',
                'link' => 'Wedding_Invitation_RSVP.php?manage=1',
            ]);
        }

        $pdo->commit();

        ivJson(200, [
            'success' => true,
            'message' => 'Thank you! Your RSVP has been saved.',
            'data'    => ['attendance' => ucfirst($attendance)],
        ]);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Isla De Amor RSVP write error: ' . $error->getMessage());
        ivJson(503, [
            'success' => false,
            'message' => 'Your RSVP could not be saved. Please try again.',
        ]);
    }
}

/* everything below needs a signed-in customer */
if ($user === null) {
    ivJson(401, ['success' => false, 'message' => 'Please sign in first.']);
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if (!is_string($sessionToken) || $sessionToken === ''
    || !is_string($requestToken) || $requestToken === ''
    || !hash_equals($sessionToken, $requestToken)) {
    ivJson(419, [
        'success' => false,
        'message' => 'Your session has expired. Please refresh the page and try again.',
    ]);
}

if ($action === 'music_upload') {
    $file = $_FILES['musicFile'] ?? null;
    if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        ivJson(422, ['success' => false, 'message' => 'Choose an audio file to upload.']);
    }
    if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 5 * 1024 * 1024) {
        ivJson(422, ['success' => false, 'message' => 'Please choose an audio file smaller than 5 MB.']);
    }
    if (!class_exists('finfo')) {
        ivJson(503, ['success' => false, 'message' => 'Audio upload is unavailable because file validation is not enabled on this server.']);
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
    $extensions = [
        'audio/mpeg' => ['mp3'],
        'audio/ogg' => ['ogg'], 'application/ogg' => ['ogg'],
        'audio/mp4' => ['m4a'], 'audio/x-m4a' => ['m4a'], 'video/mp4' => ['m4a'],
        'audio/aac' => ['aac'], 'audio/aacp' => ['aac'], 'audio/x-aac' => ['aac'],
        'audio/vnd.dlna.adts' => ['aac'],
        'audio/wav' => ['wav'], 'audio/x-wav' => ['wav'], 'audio/vnd.wave' => ['wav'],
    ];
    $fileExtension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!isset($extensions[$mime]) || !in_array($fileExtension, $extensions[$mime], true)) {
        ivJson(422, ['success' => false, 'message' => 'Use an MP3, OGG, M4A, AAC, or WAV audio file.']);
    }
    $uploadsDir = dirname(__DIR__) . '/uploads';
    if (!is_dir($uploadsDir) || !is_writable($uploadsDir)) {
        ivJson(503, ['success' => false, 'message' => 'The uploads directory is not writable on this server.']);
    }
    $filename = 'invitation-music-u' . (int)$user['id'] . '-' . bin2hex(random_bytes(16)) . '.' . $fileExtension;
    $destination = $uploadsDir . '/' . $filename;
    if (!move_uploaded_file((string)$file['tmp_name'], $destination)) {
        ivJson(500, ['success' => false, 'message' => 'The audio file could not be stored.']);
    }
    @chmod($destination, 0644);
    ivJson(200, [
        'success' => true,
        'message' => 'Background music uploaded. Save your invitation to keep it.',
        'music_url' => url('uploads/' . $filename),
    ]);
}

try {
    $pdo = islaDatabase();

    if ($action === 'save') {
        $bride = ivText($_POST['brideName'] ?? '', 150);
        $groom = ivText($_POST['groomName'] ?? '', 150);
        $date  = ivText($_POST['weddingDate'] ?? '', 10);
        $venue = ivText($_POST['venue'] ?? '', 180);

        if ($bride === '' || $groom === '' || $date === '' || $venue === '') {
            ivJson(422, [
                'success' => false,
                'message' => "Complete the couple's names, wedding date and venue.",
            ]);
        }

        $dateCheck = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateCheck || $dateCheck->format('Y-m-d') !== $date) {
            ivJson(422, ['success' => false, 'message' => 'Please enter a valid wedding date.']);
        }

        /* the editor posts its whole state; keep it so nothing is lost */
        $payload = $_POST['payload'] ?? '';
        $decoded = [];
        if (!is_string($payload) || $payload === '') {
            $decoded = [
                'brideName'   => $bride,
                'groomName'   => $groom,
                'weddingDate' => $date,
                'venue'       => $venue,
            ];
        } else {
            $decoded = json_decode($payload, true);
            if (!is_array($decoded)) {
                ivJson(422, ['success' => false, 'message' => 'The invitation data was not valid.']);
            }
        }

        $partyFields = [
            'brideParents', 'groomParents', 'principalSponsors', 'secondarySponsors',
            'maidOfHonor', 'bestMan', 'bridesmaids', 'groomsmen', 'flowerGirls',
            'ringBearer', 'coinBearer', 'bibleBearer', 'candleSponsors',
            'veilSponsors', 'cordSponsors',
        ];
        foreach ($partyFields as $field) {
            $namesText = $decoded[$field] ?? '';
            if (!is_string($namesText)
                || (function_exists('mb_strlen') ? mb_strlen($namesText, 'UTF-8') : strlen($namesText)) > 2400) {
                ivJson(422, ['success' => false, 'message' => 'Check the wedding party names. Each role can contain up to 20 names.']);
            }
            $names = [];
            foreach (preg_split('/\r\n|\r|\n/', $namesText) ?: [] as $name) {
                $name = ivText($name, 100);
                if ($name !== '') {
                    $names[] = $name;
                }
            }
            if (count($names) > 20) {
                ivJson(422, ['success' => false, 'message' => 'Each wedding party role can contain up to 20 names.']);
            }
            $decoded[$field] = implode("\n", $names);
        }
        $allowedDressCodeColors = [
            'blush', 'rose', 'burgundy', 'champagne', 'terracotta',
            'sage', 'emerald', 'dusty-blue', 'lavender', 'navy',
        ];
        $dressCodeColors = $decoded['dressCodeColors'] ?? [];
        if (!is_array($dressCodeColors) || count($dressCodeColors) > count($allowedDressCodeColors)) {
            ivJson(422, ['success' => false, 'message' => 'Choose up to 10 valid dress code colors.']);
        }
        $normalizedDressCodeColors = [];
        foreach ($dressCodeColors as $color) {
            if (!is_string($color) || !in_array($color, $allowedDressCodeColors, true)) {
                ivJson(422, ['success' => false, 'message' => 'A selected dress code color is not valid.']);
            }
            if (!in_array($color, $normalizedDressCodeColors, true)) {
                $normalizedDressCodeColors[] = $color;
            }
        }
        $decoded['dressCodeColors'] = $normalizedDressCodeColors;
        $payload = json_encode(
            $decoded,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if (!is_string($payload)) {
            ivJson(422, ['success' => false, 'message' => 'The invitation data could not be saved.']);
        }

        $musicUrl = trim((string)($decoded['musicUrl'] ?? ''));
        if ($musicUrl !== '' && ivOwnedMusicPath((int)$user['id'], $musicUrl) === null) {
            ivJson(422, ['success' => false, 'message' => 'Upload the background music from this account before saving the invitation.']);
        }

        $existing = $pdo->prepare(
            "SELECT id, public_token, payload FROM invitations WHERE user_id = :id ORDER BY id DESC LIMIT 1"
        );
        $existing->execute(['id' => (int)$user['id']]);
        $row = $existing->fetch();

        if ($row) {
            $update = $pdo->prepare(
                "UPDATE invitations
                 SET bride_name = :bride, groom_name = :groom, wedding_date = :date,
                     venue_name = :venue, payload = :payload
                 WHERE id = :id AND user_id = :user_id"
            );
            $update->execute([
                'bride'   => $bride,
                'groom'   => $groom,
                'date'    => $date,
                'venue'   => $venue,
                'payload' => $payload,
                'id'      => (int)$row['id'],
                'user_id' => (int)$user['id'],
            ]);
            $oldPayload = json_decode((string)($row['payload'] ?? ''), true);
            $oldMusicUrl = is_array($oldPayload) ? (string)($oldPayload['musicUrl'] ?? '') : '';
            if ($oldMusicUrl !== '' && $oldMusicUrl !== $musicUrl) {
                ivRemoveOwnedMusic((int)$user['id'], $oldMusicUrl);
            }
            $invitationId = (int)$row['id'];
            $publicToken = (string)$row['public_token'];
        } else {
            $publicToken = bin2hex(random_bytes(16));
            $insert = $pdo->prepare(
                "INSERT INTO invitations
                    (invitation_key, user_id, public_token, bride_name, groom_name,
                     wedding_date, venue_name, payload, is_published)
                 VALUES (:key, :user_id, :token, :bride, :groom, :date, :venue, :payload, 0)"
            );
            $insert->execute([
                'key'     => 'inv-' . $user['id'] . '-' . substr($publicToken, 0, 8),
                'user_id' => (int)$user['id'],
                'token'   => $publicToken,
                'bride'   => $bride,
                'groom'   => $groom,
                'date'    => $date,
                'venue'   => $venue,
                'payload' => $payload,
            ]);
            $invitationId = (int)$pdo->lastInsertId();
        }

        ivJson(200, [
            'success' => true,
            'message' => 'Invitation saved successfully.',
            'data'    => [
                'id'          => $invitationId,
                'publicToken' => $publicToken,
            ],
        ]);
    }

    if ($action === 'delete_rsvp') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'DELETE') ivJson(422, ['success'=>false,'message'=>'Deletion confirmation is required.']);
        $rsvpId = filter_var($_POST['rsvp_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$rsvpId) {
            ivJson(422, ['success' => false, 'message' => 'Invalid RSVP response.']);
        }

        $delete = $pdo->prepare(
            "DELETE r FROM invitation_rsvps r
             INNER JOIN invitations i ON i.id = r.invitation_id
             WHERE r.id = :rsvp_id AND i.user_id = :user_id"
        );
        $delete->execute([
            'rsvp_id' => (int)$rsvpId,
            'user_id' => (int)$user['id'],
        ]);

        if ($delete->rowCount() < 1) {
            ivJson(404, ['success' => false, 'message' => 'RSVP not found or you do not have permission to delete it.']);
        }

        ivJson(200, ['success' => true, 'message' => 'RSVP response deleted from the database.']);
    }

    if ($action === 'publish') {
        $publish = (string)($_POST['publish'] ?? '1') === '1' ? 1 : 0;

        $stmt = $pdo->prepare(
            "UPDATE invitations SET is_published = :publish
             WHERE user_id = :user_id
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['publish' => $publish, 'user_id' => (int)$user['id']]);

        $verify = $pdo->prepare(
            "SELECT public_token FROM invitations WHERE user_id = :user_id ORDER BY id DESC LIMIT 1"
        );
        $verify->execute(['user_id' => (int)$user['id']]);
        $publicToken = $verify->fetchColumn();
        if (!$publicToken) {
            ivJson(404, [
                'success' => false,
                'message' => 'Save your invitation before publishing it.',
            ]);
        }

        ivJson(200, [
            'success' => true,
            'message' => $publish ? 'Your invitation is now live.' : 'Your invitation is now private.',
            'data'    => ['isPublished' => (bool)$publish, 'publicToken' => (string)$publicToken],
        ]);
    }

    ivJson(400, ['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $error) {
    error_log('Isla De Amor invitation write error: ' . $error->getMessage());
    ivJson(503, [
        'success' => false,
        'message' => 'Your invitation could not be saved. Please try again.',
    ]);
}
