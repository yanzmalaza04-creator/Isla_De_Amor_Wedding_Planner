<?php
declare(strict_types=1);
define('APP_ENV', 'development');
require_once __DIR__ . '/../api/reset_mail.php';
putenv('SMTP_HOST=127.0.0.1');
putenv('SMTP_PORT=8026');
putenv('SMTP_ENCRYPTION=none');
putenv('SMTP_USERNAME=test');
putenv('SMTP_PASSWORD=test');
putenv('SMTP_FROM=test@example.test');
putenv('APP_PUBLIC_URL=http://localhost/Isla_De_Amor_Wedding_Planner');
$config = resetMailConfig();
if ($config['url'] !== 'http://localhost/Isla_De_Amor_Wedding_Planner') throw new RuntimeException('Local URL was not retained.');
foreach (['http://example.test', 'https://user@example.test', 'https://example.test/path?query=x', 'https://example.test/#fragment'] as $url) {
    putenv('APP_PUBLIC_URL=' . $url);
    try { resetMailConfig(); throw new RuntimeException('Unsafe URL accepted.'); }
    catch (RuntimeException $error) { if ($error->getMessage() === 'Unsafe URL accepted.') throw $error; }
}
putenv('APP_PUBLIC_URL=https://example.test');
putenv('SMTP_HOST=example.test');
try { resetMailConfig(); throw new RuntimeException('Unencrypted external SMTP accepted.'); }
catch (RuntimeException $error) { if ($error->getMessage() === 'Unencrypted external SMTP accepted.') throw $error; }
echo "Reset email configuration checks passed.\n";
