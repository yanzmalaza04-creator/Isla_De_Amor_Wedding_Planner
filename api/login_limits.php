<?php
declare(strict_types=1);

final class LoginLimitSetupException extends RuntimeException {}

/** Count attempts across sessions without storing the email or IP address. */
function loginAttemptScopes(string $area, string $email, string $ip): array
{
    return [
        hash('sha256', "login:v1:ip\0" . $area . "\0" . $ip) => 100,
        hash('sha256', "login:v1:account-ip\0" . $area . "\0" . $ip . "\0" . $email) => 10,
    ];
}

function loginAttemptAllowed(PDO $pdo, string $area, string $email, string $ip): bool
{
    $scopes = loginAttemptScopes($area, $email, $ip);
    ksort($scopes);
    try {
        $pdo->beginTransaction();
        $increment = $pdo->prepare("INSERT INTO login_attempt_limits (scope_hash, attempts, window_started_at)
            VALUES (?, 1, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE
            attempts = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, LEAST(attempts + 1, 101)),
            window_started_at = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), window_started_at)");
        $read = $pdo->prepare('SELECT attempts FROM login_attempt_limits WHERE scope_hash = ?');
        $allowed = true;
        foreach ($scopes as $scope => $limit) {
            $increment->execute([$scope]);
            $read->execute([$scope]);
            if ((int)$read->fetchColumn() > $limit) $allowed = false;
        }
        $pdo->commit();
        // Bounded cleanup keeps old counters from accumulating indefinitely.
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM login_attempt_limits WHERE window_started_at < UTC_TIMESTAMP() - INTERVAL 2 HOUR LIMIT 100');
        }
        return $allowed;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1146) {
            throw new LoginLimitSetupException('Login security database migration is missing.', 0, $error);
        }
        throw $error;
    }
}

/** A successful login clears its account/IP counter; the shared IP limit remains. */
function loginAttemptSucceeded(PDO $pdo, string $area, string $email, string $ip): void
{
    $scope = hash('sha256', "login:v1:account-ip\0" . $area . "\0" . $ip . "\0" . $email);
    $delete = $pdo->prepare('DELETE FROM login_attempt_limits WHERE scope_hash = ?');
    $delete->execute([$scope]);
}
