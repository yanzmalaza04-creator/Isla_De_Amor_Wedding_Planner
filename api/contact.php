<?php
/**
 * api/contact.php
 * Isla De Amor — Customer and Admin Messaging API
 */

require_once dirname(__DIR__) . '/config/session.php';

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

/* ---------------------------------------------------------
   RESPONSE / INPUT HELPERS
--------------------------------------------------------- */

function messageResponse(
    bool $success,
    array $data = [],
    int $status = 200
): void {
    http_response_code($status);

    // Keep the response fields at the top level because both the
    // customer Contact.js and admin Message.js read result.messages,
    // result.threads, result.message, and result.error directly.
    echo json_encode(
        array_merge(['success' => $success], $data),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

function messageInput()
{
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);

    return is_array($json) ? $json : $_POST;
}

function messageText(
    mixed $value,
    int $maxLength = 5000
): string {
    $text = trim((string) $value);

    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength);
    }

    return substr($text, 0, $maxLength);
}
function messageRequireCsrf()
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? ($_POST['csrf_token'] ?? '');

    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (
        !$sessionToken ||
        !$provided ||
        !hash_equals($sessionToken, $provided)
    ) {
        messageResponse(false, [
            'error' => 'Invalid or expired security token.'
        ], 403);
    }
}

function messageCurrentUser()
{
    return $_SESSION['user'] ?? [];
}

function messageCurrentUserId()
{
    $user = messageCurrentUser();

    $id = $user['id'] ?? $user['user_id'] ?? null;

    return filter_var($id, FILTER_VALIDATE_INT) ?: null;
}

function messageIsAdmin()
{
    /* Administrators authenticate into $_SESSION['admin'] (see
       ADMIN/pages/Admin_Login.php), while customers live in
       $_SESSION['user']. Checking only the customer session meant an
       admin could never read or reply to a message. Both are checked
       here, and the admin session is the authoritative one. */
    $admin = $_SESSION['admin'] ?? null;

    if (is_array($admin) && !empty($admin['id'])) {
        $adminRole = strtolower((string)($admin['role'] ?? ''));

        if (in_array($adminRole, ['owner', 'admin', 'staff'], true)) {
            return true;
        }
    }

    $user = messageCurrentUser();
    $role = strtolower((string)($user['role'] ?? ''));

    return !empty($user['is_admin'])
        || in_array($role, ['owner', 'admin', 'staff'], true);
}

function messageRequireAdmin()
{
    if (!messageIsAdmin()) {
        messageResponse(false, [
            'error' => 'Administrator access required.'
        ], 403);
    }
}

function messageEnsureReactionSchema(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS message_reactions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            message_id BIGINT UNSIGNED NOT NULL,
            actor_type ENUM('customer','admin') NOT NULL,
            actor_key VARCHAR(80) NOT NULL,
            reaction_type ENUM('love') NOT NULL DEFAULT 'love',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_message_reaction_actor (message_id, actor_type, actor_key),
            CONSTRAINT fk_message_reactions_message
                FOREIGN KEY (message_id) REFERENCES messages(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB"
    );
    $ready = true;
}

function messageReactionIdentity(bool $admin): array
{
    if ($admin) {
        $adminSession = $_SESSION['admin'] ?? [];
        $adminId = is_array($adminSession) ? ($adminSession['id'] ?? null) : null;

        if (!empty($adminId)) {
            return [
                'actor_type' => 'admin',
                'actor_key' => 'admin:' . hash('sha256', (string)$adminId)
            ];
        }

        $userId = messageCurrentUserId();
        if ($userId) {
            return [
                'actor_type' => 'admin',
                'actor_key' => 'admin-user:' . $userId
            ];
        }

        messageResponse(false, ['error' => 'Administrator identity is unavailable.'], 401);
    }

    $userId = messageCurrentUserId();
    if ($userId) {
        return [
            'actor_type' => 'customer',
            'actor_key' => 'customer:' . $userId
        ];
    }

    $guestKey = $_SESSION['contact_guest_key'] ?? '';
    if (is_string($guestKey) && $guestKey !== '') {
        return [
            'actor_type' => 'customer',
            'actor_key' => 'guest:' . hash('sha256', $guestKey)
        ];
    }

    messageResponse(false, ['error' => 'Your conversation identity is unavailable.'], 401);
}

function messageAttachReactions(PDO $pdo, array $messages, array $identity): array
{
    messageEnsureReactionSchema($pdo);
    $messageIds = [];

    foreach ($messages as &$message) {
        $message['reaction_count'] = 0;
        $message['reacted_by_me'] = 0;
        $messageIds[] = (int)$message['id'];
    }
    unset($message);

    if (!$messageIds) {
        return $messages;
    }

    $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
    $query = $pdo->prepare(
        "SELECT message_id, COUNT(*) AS reaction_count,
                SUM(CASE WHEN actor_type = ? AND actor_key = ? THEN 1 ELSE 0 END) AS reacted_by_me
         FROM message_reactions
         WHERE message_id IN ({$placeholders})
         GROUP BY message_id"
    );
    $query->execute(array_merge([
        $identity['actor_type'],
        $identity['actor_key']
    ], $messageIds));

    $reactionsByMessage = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $reaction) {
        $reactionsByMessage[(int)$reaction['message_id']] = [
            'reaction_count' => (int)$reaction['reaction_count'],
            'reacted_by_me' => (int)$reaction['reacted_by_me']
        ];
    }

    foreach ($messages as &$message) {
        $messageId = (int)$message['id'];
        if (isset($reactionsByMessage[$messageId])) {
            $message = array_merge($message, $reactionsByMessage[$messageId]);
        }
    }
    unset($message);

    return $messages;
}

function messageToggleReaction(
    PDO $pdo,
    int $messageId,
    array $identity,
    ?int $threadId = null
): array {
    messageEnsureReactionSchema($pdo);
    $pdo->beginTransaction();

    $messageQuery = $pdo->prepare(
        'SELECT id FROM messages WHERE id = ?' .
            ($threadId === null ? '' : ' AND thread_id = ?') .
            ' FOR UPDATE'
    );
    $parameters = [$messageId];
    if ($threadId !== null) {
        $parameters[] = $threadId;
    }
    $messageQuery->execute($parameters);

    if (!$messageQuery->fetchColumn()) {
        $pdo->rollBack();
        messageResponse(false, ['error' => 'Message not found in this conversation.'], 404);
    }

    $existing = $pdo->prepare(
        'SELECT id FROM message_reactions
         WHERE message_id = ? AND actor_type = ? AND actor_key = ?
         LIMIT 1 FOR UPDATE'
    );
    $existing->execute([
        $messageId,
        $identity['actor_type'],
        $identity['actor_key']
    ]);
    $reactionId = $existing->fetchColumn();

    if ($reactionId) {
        $delete = $pdo->prepare('DELETE FROM message_reactions WHERE id = ?');
        $delete->execute([(int)$reactionId]);
        $reactedByMe = 0;
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO message_reactions
                (message_id, actor_type, actor_key, reaction_type)
             VALUES (?, ?, ?, 'love')"
        );
        $insert->execute([
            $messageId,
            $identity['actor_type'],
            $identity['actor_key']
        ]);
        $reactedByMe = 1;
    }

    $countQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM message_reactions WHERE message_id = ?'
    );
    $countQuery->execute([$messageId]);
    $reactionCount = (int)$countQuery->fetchColumn();
    $pdo->commit();

    return [
        'message_id' => $messageId,
        'reaction_count' => $reactionCount,
        'reacted_by_me' => $reactedByMe
    ];
}

/**
 * A customer can only access the conversation whose ID was
 * assigned to their current PHP session after contact_submit.
 */
function messageCustomerThread(PDO $pdo, bool $required = true): ?array
{
    $threadId = filter_var(
        $_SESSION['contact_thread_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    // Restore a logged-in customer's existing thread after a new browser
    // session. Guest conversations remain tied to their PHP session key.
    if (!$threadId || $threadId < 1) {
        $currentUserId = messageCurrentUserId();

        if ($currentUserId) {
            $restore = $pdo->prepare(
                'SELECT id FROM message_threads
                 WHERE user_id = ?
                 ORDER BY COALESCE(last_message_at, created_at) DESC, id DESC
                 LIMIT 1'
            );
            $restore->execute([$currentUserId]);
            $restoredId = $restore->fetchColumn();
            if ($restoredId) {
                $threadId = (int)$restoredId;
                $_SESSION['contact_thread_id'] = $threadId;
            }
        } elseif (!empty($_SESSION['contact_guest_key'])) {
            $guestKey = 'guest:' . hash('sha256', (string)$_SESSION['contact_guest_key']);
            $restore = $pdo->prepare(
                'SELECT id FROM message_threads WHERE thread_key = ? LIMIT 1'
            );
            $restore->execute([$guestKey]);
            $restoredId = $restore->fetchColumn();
            if ($restoredId) {
                $threadId = (int)$restoredId;
                $_SESSION['contact_thread_id'] = $threadId;
            }
        }
    }

    if (!$threadId || $threadId < 1) {
        if (!$required) {
            return null;
        }

        messageResponse(false, [
            'error' => 'No customer conversation is linked to this session.'
        ], 401);
    }

    $stmt = $pdo->prepare(
        'SELECT id, user_id, customer_name, customer_email, status
         FROM message_threads
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([$threadId]);
    $thread = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$thread) {
        unset($_SESSION['contact_thread_id']);

        if (!$required) {
            return null;
        }

        messageResponse(false, [
            'error' => 'Conversation not found.'
        ], 404);
    }

    // If the session belongs to a logged-in account, verify ownership.
    $currentUserId = messageCurrentUserId();

    if (
        $currentUserId &&
        $thread['user_id'] !== null &&
        (int)$thread['user_id'] !== (int)$currentUserId
    ) {
        messageResponse(false, [
            'error' => 'You are not allowed to access this conversation.'
        ], 403);
    }

    return $thread;
}

/* ---------------------------------------------------------
   MAIN REQUEST
--------------------------------------------------------- */

try {
    $pdo = app_db();

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $input = $method === 'POST' ? messageInput() : $_GET;
    $action = trim((string)($input['action'] ?? ''));

    /* =====================================================
       CUSTOMER — SUBMIT CONTACT MESSAGE
    ===================================================== */

    if ($method === 'POST' && $action === 'contact_submit') {
        messageRequireCsrf();

        $name = messageText($input['name'] ?? '', 150);
        $email = strtolower(messageText($input['email'] ?? '', 190));
        $phone = messageText($input['phone'] ?? '', 40);
        $subject = messageText($input['subject'] ?? '', 150);
        $body = messageText($input['message'] ?? '', 5000);

        if ($name === '' || $email === '' || $body === '') {
            messageResponse(false, [
                'error' => 'Name, email, and message are required.'
            ], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            messageResponse(false, [
                'error' => 'Please enter a valid email address.'
            ], 422);
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s().]{5,40}$/', $phone)) {
            messageResponse(false, [
                'error' => 'Please enter a valid phone number.'
            ], 422);
        }

        $userId = messageCurrentUserId();

        // If this is a logged-in account, use its actual database ID.
        if ($userId) {
            $userStmt = $pdo->prepare(
                'SELECT id, email, full_name
                 FROM users
                 WHERE id = ?
                 LIMIT 1'
            );

            $userStmt->execute([$userId]);
            $account = $userStmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                messageResponse(false, [
                    'error' => 'Your account session is invalid. Please sign in again.'
                ], 401);
            }

            $userId = (int)$account['id'];
        } else {
            // Link an existing account only when the email matches.
            $userStmt = $pdo->prepare(
                'SELECT id FROM users WHERE email = ? LIMIT 1'
            );

            $userStmt->execute([$email]);
            $account = $userStmt->fetch(PDO::FETCH_ASSOC);

            $userId = $account ? (int)$account['id'] : null;
        }

        /*
         * One thread per authenticated account.
         * Guest threads use a random session token.
         */
        if ($userId) {
            $threadKey = 'user:' . $userId;
        } else {
            if (empty($_SESSION['contact_guest_key'])) {
                $_SESSION['contact_guest_key'] = bin2hex(random_bytes(32));
            }

            $threadKey = 'guest:' . hash(
                'sha256',
                $_SESSION['contact_guest_key']
            );
        }

        $formattedBody = '';

        if ($subject !== '') {
            $formattedBody .= "Inquiry Type: {$subject}\n";
        }

        if ($phone !== '') {
            $formattedBody .= "Phone: {$phone}\n";
        }

        if ($formattedBody !== '') {
            $formattedBody .= "\n";
        }

        $formattedBody .= $body;

        $pdo->beginTransaction();

        $threadStmt = $pdo->prepare(
            "INSERT INTO message_threads
                (thread_key, user_id, customer_name, customer_email,
                 status, last_message_at)
             VALUES (?, ?, ?, ?, 'open', NOW())
             ON DUPLICATE KEY UPDATE
                customer_name = VALUES(customer_name),
                customer_email = VALUES(customer_email),
                user_id = COALESCE(VALUES(user_id), user_id),
                status = 'open',
                last_message_at = NOW()"
        );

        $threadStmt->execute([
            $threadKey,
            $userId,
            $name,
            $email
        ]);

        $findThread = $pdo->prepare(
            'SELECT id FROM message_threads WHERE thread_key = ? LIMIT 1'
        );

        $findThread->execute([$threadKey]);
        $thread = $findThread->fetch(PDO::FETCH_ASSOC);

        if (!$thread) {
            throw new RuntimeException('Unable to create conversation.');
        }

        $threadId = (int)$thread['id'];

        $insertMessage = $pdo->prepare(
            "INSERT INTO messages
                (thread_id, sender_type, sender_name, body, is_read)
             VALUES (?, 'customer', ?, ?, 0)"
        );

        $insertMessage->execute([
            $threadId,
            $name,
            $formattedBody
        ]);

        $adminNotice = $pdo->prepare(
            "INSERT INTO admin_notifications (title, body, type, link)
             VALUES (?, ?, 'message', ?)"
        );
        $adminNotice->execute([
            'New customer message',
            $name . ' sent a new message.',
            '../pages/Message.php'
        ]);

        $pdo->commit();

        // Bind this conversation to the current browser session.
        $_SESSION['contact_thread_id'] = $threadId;
        $_SESSION['contact_customer_name'] = $name;
        $_SESSION['contact_customer_email'] = $email;

        messageResponse(true, [
            'message' => 'Your message has been sent successfully.',
            'thread_id' => $threadId
        ], 201);
    }

    /* =====================================================
       ADMIN — ADMIN ACTIONS
    ===================================================== */

    $adminActions = [
        'list_threads',
        'get_messages',
        'send_reply',
        'mark_read',
        'react_message',
        'archive_thread',
        'delete_thread',
        'delete_message',
        'edit_message'
    ];

    if (in_array($action, $adminActions, true)) {
        messageRequireAdmin();

        if ($method === 'GET' && $action === 'list_threads') {
            $stmt = $pdo->query(
                "SELECT
                    t.id,
                    t.thread_key,
                    t.user_id,
                    t.customer_name,
                    t.customer_email,
                    t.status,
                    t.last_message_at,
                    u.phone AS customer_phone,
                    u.profile_image,
                    (
                        SELECT m.body
                        FROM messages m
                        WHERE m.thread_id = t.id
                        ORDER BY m.created_at DESC, m.id DESC
                        LIMIT 1
                    ) AS latest_message,
                    (
                        SELECT m.sender_type
                        FROM messages m
                        WHERE m.thread_id = t.id
                        ORDER BY m.created_at DESC, m.id DESC
                        LIMIT 1
                    ) AS latest_sender,
                    (
                        SELECT COUNT(*)
                        FROM messages unread
                        WHERE unread.thread_id = t.id
                          AND unread.sender_type = 'customer'
                          AND unread.is_read = 0
                    ) AS unread_count
                 FROM message_threads t
                 LEFT JOIN users u ON u.id = t.user_id
                 ORDER BY
                    COALESCE(t.last_message_at, t.created_at) DESC,
                    t.id DESC"
            );

            messageResponse(true, [
                'threads' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ]);
        }

        if ($method === 'GET' && $action === 'get_messages') {
            $threadId = filter_var(
                $input['thread_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$threadId || $threadId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid conversation.'
                ], 422);
            }

            $stmt = $pdo->prepare(
                "SELECT id, thread_id, sender_type, sender_name,
                        body, is_read, created_at
                 FROM messages
                 WHERE thread_id = ?
                 ORDER BY created_at ASC, id ASC"
            );

            $stmt->execute([$threadId]);

            $messages = messageAttachReactions(
                $pdo,
                $stmt->fetchAll(PDO::FETCH_ASSOC),
                messageReactionIdentity(true)
            );

            messageResponse(true, [
                'messages' => $messages
            ]);
        }

        if ($method !== 'POST') {
            messageResponse(false, [
                'error' => 'Unsupported request method.'
            ], 405);
        }

        messageRequireCsrf();

        if ($action === 'react_message') {
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            if (!$messageId || $messageId < 1) {
                messageResponse(false, ['error' => 'Invalid message.'], 422);
            }

            messageResponse(true, array_merge(
                ['message' => 'Reaction updated.'],
                messageToggleReaction(
                    $pdo,
                    $messageId,
                    messageReactionIdentity(true)
                )
            ));
        }

        if ($action === 'send_reply') {
            $threadId = filter_var(
                $input['thread_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $body = messageText($input['message'] ?? '', 5000);

            if (!$threadId || $threadId < 1 || $body === '') {
                messageResponse(false, [
                    'error' => 'A conversation and reply are required.'
                ], 422);
            }

            // Admin accounts are stored in their own session namespace.
            // Do not read the customer session when labelling an admin reply.
            $admin = $_SESSION['admin'] ?? [];

            $adminName = messageText(
                $admin['full_name']
                    ?? $admin['name']
                    ?? $_SESSION['adminName']
                    ?? 'Isla De Amor Admin',
                150
            );

            $pdo->beginTransaction();

            $check = $pdo->prepare(
                'SELECT id, user_id FROM message_threads WHERE id = ? FOR UPDATE'
            );

            $check->execute([$threadId]);
            $thread = $check->fetch(PDO::FETCH_ASSOC);

            if (!$thread) {
                $pdo->rollBack();

                messageResponse(false, [
                    'error' => 'Conversation not found.'
                ], 404);
            }

            $insert = $pdo->prepare(
                "INSERT INTO messages
                    (thread_id, sender_type, sender_name, body, is_read)
                 VALUES (?, 'admin', ?, ?, 0)"
            );

            $insert->execute([$threadId, $adminName, $body]);

            // Capture the new message id BEFORE the thread UPDATE below,
            // otherwise lastInsertId() returns 0 (the UPDATE resets it).
            $messageId = (int)$pdo->lastInsertId();

            $update = $pdo->prepare(
                "UPDATE message_threads
                 SET status = 'open', last_message_at = NOW()
                 WHERE id = ?"
            );

            $update->execute([$threadId]);

            if (!empty($thread['user_id'])) {
                $customerNotice = $pdo->prepare(
                    "INSERT INTO notifications (user_id, title, body, type, link)
                     VALUES (?, ?, ?, 'message', ?)"
                );
                $customerNotice->execute([
                    (int)$thread['user_id'],
                    'New reply from Isla De Amor',
                    $adminName . ' replied to your message.',
                    'Contact_Us.php#userInboxTitle'
                ]);
            }

            $pdo->commit();

            messageResponse(true, [
                'message' => 'Reply sent successfully.',
                'message_id' => $messageId
            ], 201);
        }

        if ($action === 'mark_read') {
            $threadId = filter_var(
                $input['thread_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$threadId || $threadId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid conversation.'
                ], 422);
            }

            $stmt = $pdo->prepare(
                "UPDATE messages
                 SET is_read = 1
                 WHERE thread_id = ?
                   AND sender_type = 'customer'
                   AND is_read = 0"
            );

            $stmt->execute([$threadId]);

            messageResponse(true, [
                'message' => 'Messages marked as read.'
            ]);
        }

        if ($action === 'archive_thread') {
            $threadId = filter_var(
                $input['thread_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $status = ($input['status'] ?? '') === 'archived'
                ? 'archived'
                : 'open';

            if (!$threadId || $threadId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid conversation.'
                ], 422);
            }

            $stmt = $pdo->prepare(
                'UPDATE message_threads SET status = ? WHERE id = ?'
            );

            $stmt->execute([$status, $threadId]);

            messageResponse(true, [
                'message' => 'Conversation updated.'
            ]);
        }

        if ($action === 'delete_thread') {
            if (trim((string)($input['confirm_word'] ?? '')) !== 'DELETE') messageResponse(false, ['error'=>'Deletion confirmation is required.'], 422);
            $threadId = filter_var(
                $input['thread_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$threadId || $threadId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid conversation.'
                ], 422);
            }

            $pdo->beginTransaction();

            // Delete all messages belonging to this conversation first.
            $deleteMessages = $pdo->prepare(
                'DELETE FROM messages WHERE thread_id = ?'
            );
            $deleteMessages->execute([$threadId]);

            // Then delete the thread row itself. The FK ON DELETE CASCADE
            // on messages(thread_id) also covers this, but we delete
            // explicitly for clarity and safety across storage engines.
            $stmt = $pdo->prepare(
                'DELETE FROM message_threads WHERE id = ?'
            );
            $stmt->execute([$threadId]);

            $pdo->commit();

            messageResponse(true, [
                'message' => 'Conversation deleted.'
            ]);
        }

        if ($action === 'delete_message') {
            if (trim((string)($input['confirm_word'] ?? '')) !== 'DELETE') messageResponse(false, ['error'=>'Deletion confirmation is required.'], 422);
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$messageId || $messageId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid message.'
                ], 422);
            }

            $stmt = $pdo->prepare(
                'DELETE FROM messages WHERE id = ?'
            );

            $stmt->execute([$messageId]);

            messageResponse(true, [
                'message' => 'Message deleted.'
            ]);
        }

        if ($action === 'edit_message') {
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $body = messageText($input['message'] ?? '', 5000);

            if (!$messageId || $messageId < 1 || $body === '') {
                messageResponse(false, [
                    'error' => 'Invalid message or empty reply.'
                ], 422);
            }

            $stmt = $pdo->prepare(
                "UPDATE messages
                 SET body = ?
                 WHERE id = ?
                   AND sender_type = 'admin'"
            );

            $stmt->execute([$body, $messageId]);

            messageResponse(true, [
                'message' => 'Reply updated.'
            ]);
        }
    }

    /* =====================================================
       CUSTOMER — LOAD OWN CONVERSATION
    ===================================================== */

    $customerActions = [
        'get_customer_messages',
        'customer_react_message',
        'customer_mark_read',
        'customer_archive_thread',
        'customer_delete_message',
        'customer_edit_message'
    ];

    if (in_array($action, $customerActions, true)) {
        if (!in_array($method, ['GET', 'POST'], true)) {
            messageResponse(false, [
                'error' => 'Unsupported request method.'
            ], 405);
        }

        if ($method === 'POST') {
            messageRequireCsrf();
        }

        if ($action === 'get_customer_messages' && $method === 'GET') {
            $thread = messageCustomerThread($pdo, false);

            if (!$thread) {
                messageResponse(true, [
                    'thread' => null,
                    'messages' => []
                ]);
            }

            $threadId = (int)$thread['id'];

            $stmt = $pdo->prepare(
                "SELECT id, thread_id, sender_type, sender_name,
                        body, is_read, created_at
                 FROM messages
                 WHERE thread_id = ?
                 ORDER BY created_at ASC, id ASC"
            );

            $stmt->execute([$threadId]);

            $messages = messageAttachReactions(
                $pdo,
                $stmt->fetchAll(PDO::FETCH_ASSOC),
                messageReactionIdentity(false)
            );

            messageResponse(true, [
                'thread' => $thread,
                'messages' => $messages
            ]);
        }

        if (in_array($action, [
            'customer_react_message',
            'customer_delete_message',
            'customer_edit_message'
        ], true) && $method !== 'POST') {
            messageResponse(false, ['error' => 'Unsupported request method.'], 405);
        }

        $thread = messageCustomerThread($pdo);
        $threadId = (int)$thread['id'];

        if ($action === 'customer_react_message') {
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            if (!$messageId || $messageId < 1) {
                messageResponse(false, ['error' => 'Invalid message.'], 422);
            }

            messageResponse(true, array_merge(
                ['message' => 'Reaction updated.'],
                messageToggleReaction(
                    $pdo,
                    $messageId,
                    messageReactionIdentity(false),
                    $threadId
                )
            ));
        }

        if ($action === 'customer_mark_read' && $method === 'POST') {
            $stmt = $pdo->prepare(
                "UPDATE messages
                 SET is_read = 1
                 WHERE thread_id = ?
                   AND sender_type = 'admin'
                   AND is_read = 0"
            );

            $stmt->execute([$threadId]);

            messageResponse(true, [
                'message' => 'Admin replies marked as read.'
            ]);
        }

        if ($action === 'customer_archive_thread' && $method === 'POST') {
            $status = ($input['status'] ?? '') === 'archived'
                ? 'archived'
                : 'open';

            $stmt = $pdo->prepare(
                'UPDATE message_threads SET status = ? WHERE id = ?'
            );

            $stmt->execute([$status, $threadId]);

            messageResponse(true, [
                'message' => 'Your conversation was updated.',
                'status' => $status
            ]);
        }

        if ($action === 'customer_delete_message' && $method === 'POST') {
            if (trim((string)($input['confirm_word'] ?? '')) !== 'DELETE') messageResponse(false, ['error'=>'Deletion confirmation is required.'], 422);
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$messageId || $messageId < 1) {
                messageResponse(false, [
                    'error' => 'Invalid message.'
                ], 422);
            }

            // Customers can delete only their own messages in their thread.
            $stmt = $pdo->prepare(
                "DELETE FROM messages
                 WHERE id = ?
                   AND thread_id = ?
                   AND sender_type = 'customer'"
            );

            $stmt->execute([$messageId, $threadId]);

            if ($stmt->rowCount() < 1) {
                messageResponse(false, [
                    'error' => 'Message not found or cannot be deleted.'
                ], 404);
            }

            messageResponse(true, [
                'message' => 'Your message was deleted.'
            ]);
        }

        if ($action === 'customer_edit_message' && $method === 'POST') {
            $messageId = filter_var(
                $input['message_id'] ?? null,
                FILTER_VALIDATE_INT
            );
            $body = trim((string)($input['message'] ?? ''));
            $bodyLength = function_exists('mb_strlen')
                ? mb_strlen($body, 'UTF-8')
                : strlen($body);

            if (!$messageId || $messageId < 1 || $body === '' || $bodyLength > 5000) {
                messageResponse(false, [
                    'error' => 'Enter a message of 1 to 5,000 characters.'
                ], 422);
            }

            $pdo->beginTransaction();
            $check = $pdo->prepare(
                "SELECT id
                 FROM messages
                 WHERE id = ?
                   AND thread_id = ?
                   AND sender_type = 'customer'
                 LIMIT 1
                 FOR UPDATE"
            );
            $check->execute([$messageId, $threadId]);

            if (!$check->fetchColumn()) {
                $pdo->rollBack();
                messageResponse(false, [
                    'error' => 'Message not found or cannot be edited.'
                ], 404);
            }

            $update = $pdo->prepare(
                "UPDATE messages
                 SET body = ?
                 WHERE id = ?
                   AND thread_id = ?
                   AND sender_type = 'customer'"
            );
            $update->execute([$body, $messageId, $threadId]);
            $pdo->commit();

            messageResponse(true, [
                'message' => 'Your message was updated.'
            ]);
        }
    }

    messageResponse(false, [
        'error' => 'Unknown message action.'
    ], 400);

} catch (Throwable $e) {
    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    error_log('[CONTACT API] ' . $e->getMessage());

    messageResponse(false, [
        'error' => 'Something went wrong while processing the message.'
    ], 500);
}
