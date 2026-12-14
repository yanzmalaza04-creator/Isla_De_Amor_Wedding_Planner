<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/phpmailer/src/Exception.php';
require_once dirname(__DIR__) . '/includes/phpmailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/includes/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class MailConfigurationException extends RuntimeException {}

/** Load private server configuration, never a URL or address supplied by the request. */
function resetMailConfig(): array
{
    $path = dirname(__DIR__) . '/config/mail.php';
    $file = is_file($path) ? require $path : [];
    if (!is_array($file)) $file = [];
    $get = static function (string $env, string $key, $default = '') use ($file) {
        $value = getenv($env);
        return $value !== false && $value !== '' ? $value : ($file[$key] ?? $default);
    };
    $cfg = [
        'url' => rtrim(trim((string)$get('APP_PUBLIC_URL', 'public_base_url')), '/'),
        'host' => trim((string)$get('SMTP_HOST', 'smtp_host')),
        'port' => (int)$get('SMTP_PORT', 'smtp_port', 587),
        'encryption' => strtolower(trim((string)$get('SMTP_ENCRYPTION', 'smtp_encryption', 'tls'))),
        'username' => (string)$get('SMTP_USERNAME', 'smtp_username'),
        'password' => (string)$get('SMTP_PASSWORD', 'smtp_password'),
        'from' => trim((string)$get('SMTP_FROM', 'smtp_from')),
        'from_name' => trim((string)$get('SMTP_FROM_NAME', 'smtp_from_name', 'Isla De Amor')),
    ];
    $parts = parse_url($cfg['url']);
    $localUrl = is_array($parts) && in_array(strtolower((string)($parts['host'] ?? '')), ['localhost', '127.0.0.1', '[::1]'], true);
    $validUrl = is_array($parts) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])
        && !isset($parts['query']) && !isset($parts['fragment'])
        && (($parts['scheme'] ?? '') === 'https' || (APP_ENV === 'development' && $localUrl && ($parts['scheme'] ?? '') === 'http'));
    $localSmtp = APP_ENV === 'development' && in_array(strtolower($cfg['host']), ['localhost', '127.0.0.1', '::1'], true);
    if (!$validUrl || $cfg['host'] === '' || $cfg['port'] < 1 || $cfg['port'] > 65535
        || !filter_var($cfg['from'], FILTER_VALIDATE_EMAIL)
        || !in_array($cfg['encryption'], $localSmtp ? ['tls', 'smtps', 'none'] : ['tls', 'smtps'], true)
        || (!$localSmtp && ($cfg['username'] === '' || $cfg['password'] === ''))
        || (($cfg['username'] === '') !== ($cfg['password'] === ''))) {
        throw new MailConfigurationException('Mail delivery configuration is incomplete.');
    }
    return $cfg;
}

/** Create one SMTP message using the same private configuration as password reset. */
function configuredMailer(array $cfg): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $cfg['host'];
    $mail->Port = $cfg['port'];
    $mail->SMTPAuth = $cfg['username'] !== '';
    $mail->Username = $cfg['username'];
    $mail->Password = $cfg['password'];
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    if ($cfg['encryption'] === 'tls') $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    elseif ($cfg['encryption'] === 'smtps') $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    else $mail->SMTPAutoTLS = false; // Only permitted for a local development SMTP server.
    $mail->setFrom($cfg['from'], $cfg['from_name']);
    return $mail;
}

function sendResetMail(array $cfg, string $email, string $token): void
{
    $mail = configuredMailer($cfg);
    $mail->addAddress($email);
    $mail->Subject = 'Reset your Isla De Amor password';
    $link = $cfg['url'] . '/frontend/pages/Reset_Password.php#token=' . $token;
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $mail->isHTML(true);
    $mail->Body = '<p>We received a request to reset your Isla De Amor password.</p>'
        . '<p>This link expires in 30 minutes.</p>'
        . '<p><a href="' . $safeLink . '" style="display:inline-block;padding:12px 20px;background:#71354e;color:#fff;border-radius:8px;font-weight:bold">Choose a new password</a></p>'
        . '<p>If the button does not open, copy and paste this full address into your browser:</p>'
        . '<p style="overflow-wrap:anywhere">' . $safeLink . '</p>'
        . '<p>If you did not request this, you can ignore this email.</p>';
    $mail->AltBody = "We received a request to reset your Isla De Amor password.\n\n"
        . "Open this link within 30 minutes:\n" . $link . "\n\n"
        . "If you did not request this, you can ignore this email.";
    $mail->send();
}
