<?php
declare(strict_types=1);
// Test-only router: opt in on PHP's local development server.
if (PHP_SAPI !== 'cli-server' || getenv('ISLA_RESET_TEST_ROUTER') !== '1') {
    http_response_code(404);
    exit;
}
if (parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) === '/__reset_test_database') {
    require_once dirname(__DIR__, 2) . '/config/database.php';
    header('Content-Type: application/json');
    echo json_encode([
        'database' => app_db()->query('SELECT DATABASE()')->fetchColumn(),
        'smtp_host' => getenv('SMTP_HOST') ?: '',
        'smtp_port' => (int)(getenv('SMTP_PORT') ?: 0),
        'smtp_auth_set' => (bool)getenv('SMTP_USERNAME') || (bool)getenv('SMTP_PASSWORD'),
        'private_mail_config' => is_file(dirname(__DIR__, 2) . '/config/mail.php'),
        'app_env' => getenv('APP_ENV') ?: 'development',
    ]);
    exit;
}
return false;
