<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/api/backup_archive.php';

$dir = sys_get_temp_dir() . '/ida-backup-test-' . bin2hex(random_bytes(6));
mkdir($dir, 0700);
function ensure(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
try {
    $path = $dir . '/valid.zip';
    file_put_contents($dir . '/upload', random_bytes(65536));
    $zip = new ZipArchive();
    ensure($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) === true, 'Could not create test ZIP');
    backupAddString($zip, 'database.sql', 'SELECT 1;');
    backupAddString($zip, 'manifest.json', '{}');
    backupAddFile($zip, $dir . '/upload', 'uploads/example');
    backupFinishArchive($zip, $path, ['database.sql', 'manifest.json'], 3);
    $reader = new ZipArchive();
    ensure($reader->open($path) === true, 'Could not reopen test ZIP');
    ensure($reader->getFromName('database.sql') === 'SELECT 1;', 'Database dump changed');
    ensure($reader->getFromName('uploads/example') === file_get_contents($dir . '/upload'), 'Upload changed');
    $reader->close();

    $path = $dir . '/missing.zip';
    $zip = new ZipArchive();
    ensure($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) === true, 'Could not create failure ZIP');
    backupAddString($zip, 'manifest.json', '{}');
    $failed = false;
    try { backupFinishArchive($zip, $path, ['database.sql', 'manifest.json'], 1); }
    catch (RuntimeException $e) { $failed = true; }
    ensure($failed, 'A missing database entry must fail');
    backupDiscardArchive($zip, $path);
    ensure(!file_exists($path), 'Incomplete backup must be removed');

    $path = $dir . '/source-disappeared.zip';
    $zip = new ZipArchive();
    ensure($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) === true, 'Could not create failure ZIP');
    backupAddString($zip, 'manifest.json', '{}');
    backupAddFile($zip, $dir . '/upload', 'uploads/example');
    unlink($dir . '/upload');
    $failed = false;
    try { @backupFinishArchive($zip, $path, ['manifest.json'], 2); }
    catch (RuntimeException $e) { $failed = true; }
    ensure($failed, 'A file that disappears during backup must fail');
    backupDiscardArchive($zip, $path);
    ensure(!file_exists($path), 'Failed backup must be removed');
    echo "Backup archive success and failure checks passed.\n";
} finally {
    foreach (glob($dir . '/*') ?: [] as $file) @unlink($file);
    @rmdir($dir);
}
