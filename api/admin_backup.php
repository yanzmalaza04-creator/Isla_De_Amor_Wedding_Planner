<?php

declare(strict_types=1);
// Always return JSON to the dashboard, even when PHP/database setup fails.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config/admin.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/backup_archive.php';
function bk_out(int $c, array $d): void
{
    http_response_code($c);
    echo json_encode($d, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function bk_starts_with(string $haystack, string $needle): bool
{
    return $needle === '' || substr($haystack, 0, strlen($needle)) === $needle;
}
function bk_contains(string $haystack, string $needle): bool
{
    return $needle === '' || strpos($haystack, $needle) !== false;
}
set_exception_handler(function (Throwable $e): void {
    error_log('[Backup API] ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'message' => 'Backup request failed on the server. Check the PHP error log for details.'], JSON_UNESCAPED_SLASHES);
});
$a = admin_current_user();
if (!$a || !admin_is_authorized()) bk_out(401, ['success' => false, 'message' => 'Administrator access required.']);
$pdo = app_db();
$base = dirname(__DIR__) . '/storage/private_backups';
if (!is_dir($base) && !mkdir($base, 0700, true)) bk_out(500, ['success' => false, 'message' => 'Could not create private backup directory.']);
@file_put_contents($base . '/.htaccess', "Require all denied\nDeny from all\n");
@file_put_contents($base . '/index.php', "<?php http_response_code(404); exit;\n");
$action = (string)($_REQUEST['action'] ?? 'list');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
    if (!hash_equals(admin_csrf_token(), $csrf)) bk_out(419, ['success' => false, 'message' => 'Session expired. Refresh and retry.']);
}

function bk_audit(PDO $pdo, array $a, string $action, string $file, string $status, string $details = ''): void
{
    try {
        $s = $pdo->prepare('INSERT INTO backup_audit(admin_id,action,filename,status,details) VALUES(?,?,?,?,?)');
        $s->execute([(int)$a['id'], $action, $file, $status, $details]);
    } catch (Throwable $e) {
        error_log('Backup audit: ' . $e->getMessage());
    }
}
function bk_sql(PDO $pdo): string
{
    $out = "-- Isla De Amor database backup\n-- Generated: " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
    $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as $t) {
        $name = $t[0];
        $q = '`' . str_replace('`', '``', $name) . '`';
        $create = $pdo->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM);
        $out .= "\nDROP TABLE IF EXISTS $q;\n" . $create[1] . ";\n";
        $rows = $pdo->query("SELECT * FROM $q");
        while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
            $cols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
            $out .= "INSERT INTO $q (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
    }
    return $out . "SET FOREIGN_KEY_CHECKS=1;\n";
}
if ($action === 'list') {
    $items = [];
    foreach (glob($base . '/*.zip') ?: [] as $f) {
        $items[] = ['filename' => basename($f), 'size' => filesize($f), 'created' => date('Y-m-d H:i:s', filemtime($f))];
    }
    usort($items, fn($x, $y) => strcmp($y['created'], $x['created']));
    bk_out(200, ['success' => true, 'backups' => $items]);
}
if ($action === 'download' || $action === 'delete' || $action === 'verify') {
    $file = basename((string)($_REQUEST['file'] ?? ''));
    if ($file === '' || !preg_match('/^ida-backup-[a-zA-Z0-9_-]+\.zip$/', $file)) bk_out(422, ['success' => false, 'message' => 'Invalid backup filename.']);
    $path = $base . '/' . $file;
    if (!is_file($path)) bk_out(404, ['success' => false, 'message' => 'Backup not found.']);
    if ($action === 'download') {
        bk_audit($pdo, $a, 'download', $file, 'success');
        header_remove('Content-Type');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    if ($action === 'delete') {
        if (trim((string)($_POST['confirm_word'] ?? '')) !== 'DELETE') bk_out(422, ['success' => false, 'message' => 'Deletion confirmation is required.']);
        if (!unlink($path)) bk_out(500, ['success' => false, 'message' => 'Could not delete backup.']);
        bk_audit($pdo, $a, 'delete', $file, 'success');
        bk_out(200, ['success' => true, 'message' => 'Backup deleted.']);
    }
    $zip = new ZipArchive();
    $ok = false;
    $msg = 'Backup archive is incomplete or invalid.';
    if ($zip->open($path, ZipArchive::CHECKCONS) === true) {
        $manifest = json_decode((string)$zip->getFromName('manifest.json'), true);
        $type = is_array($manifest) ? ($manifest['type'] ?? '') : '';
        $needDb = in_array($type, ['database', 'full'], true);
        $needFiles = in_array($type, ['files', 'full'], true);
        $hasFiles = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (is_string($n) && bk_starts_with($n, 'uploads/')) {
                $hasFiles = true;
                break;
            }
        }
        $ok = is_array($manifest) && $type !== '' && (!$needDb || ($zip->locateName('database.sql') !== false && strlen((string)$zip->getFromName('database.sql')) > 0)) && (!$needFiles || $hasFiles);
        $msg = $ok ? 'Backup manifest and required archive contents verified.' : 'Backup contents do not match the manifest or are incomplete.';
        $zip->close();
    }
    bk_audit($pdo, $a, 'verify', $file, $ok ? 'success' : 'failed');
    bk_out($ok ? 200 : 422, ['success' => $ok, 'message' => $msg]);
}
if ($action === 'create') {
    if (!class_exists('ZipArchive')) bk_out(500, ['success' => false, 'message' => 'PHP ZipArchive extension is required.']);
    $type = (string)($_POST['type'] ?? 'database');
    if (!in_array($type, ['database', 'files', 'full'], true)) bk_out(422, ['success' => false, 'message' => 'Invalid backup type.']);
    $file = 'ida-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
    $path = $base . '/' . $file;
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE) !== true) bk_out(500, ['success' => false, 'message' => 'Could not create backup archive.']);
    try {
        if ($type === 'database' || $type === 'full') backupAddString($zip, 'database.sql', bk_sql($pdo));
        $fileCount = 0;
        if ($type === 'files' || $type === 'full') {
            $uploads = dirname(__DIR__) . '/uploads';
            if (is_dir($uploads)) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if (!$f->isFile()) continue;
                    $rel = 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($uploads) + 1));
                    if (bk_contains($rel, '/cache/') || bk_contains($rel, '/tmp/')) continue;
                    backupAddFile($zip, $f->getPathname(), $rel);
                    $fileCount++;
                }
            }
        }
        $projectFileCount = 0;
        if ($type === 'full') {
            $projectRoot = dirname(__DIR__);
            $skip = ['storage', 'uploads', '.git', 'node_modules', 'vendor'];
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($projectRoot) + 1));
                $first = explode('/', $rel)[0];
                if (in_array($first, $skip, true) || bk_starts_with($rel, '.env') || bk_contains($rel, '/cache/') || bk_contains($rel, '/tmp/')) continue;
                backupAddFile($zip, $f->getPathname(), 'project/' . $rel);
                $projectFileCount++;
            }
        }
        $manifest = ['product' => 'Isla De Amor Wedding Planner', 'created_at' => date('c'), 'type' => $type, 'database_included' => in_array($type, ['database', 'full'], true), 'uploaded_files_count' => $fileCount, 'project_files_count' => $projectFileCount, 'created_by' => (int)$a['id']];
        backupAddString($zip, 'manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        backupFinishArchive($zip, $path, ($type === 'database' || $type === 'full') ? ['database.sql', 'manifest.json'] : ['manifest.json'], $fileCount + $projectFileCount + 1 + (int)in_array($type, ['database', 'full'], true));
        bk_audit($pdo, $a, 'create', $file, 'success', $type);
        bk_out(201, ['success' => true, 'message' => 'Backup created successfully.', 'filename' => $file, 'size' => filesize($path), 'type' => $type]);
    } catch (Throwable $e) {
        backupDiscardArchive($zip, $path);
        bk_audit($pdo, $a, 'create', $file, 'failed', $e->getMessage());
        error_log('Backup create: ' . $e->getMessage());
        bk_out(500, ['success' => false, 'message' => 'Backup failed. Check PHP error log and folder permissions.']);
    }
}
if ($action === 'reset_data') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') bk_out(405, ['success' => false, 'message' => 'POST is required.']);
    if ((string)($_POST['confirm_word'] ?? '') !== 'RESET ALL DATA' || (string)($_POST['confirm_phrase'] ?? '') !== 'CLEAN SYSTEM') bk_out(422, ['success' => false, 'message' => 'Both confirmation phrases must match exactly.']);
    if (!class_exists('ZipArchive')) bk_out(500, ['success' => false, 'message' => 'PHP ZipArchive extension is required. Reset cancelled.']);
    // Create an automatic, full safety backup before touching any records.
    $safetyFile = 'ida-backup-before-reset-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
    $safetyPath = $base . '/' . $safetyFile;
    $safeZip = new ZipArchive();
    if ($safeZip->open($safetyPath, ZipArchive::CREATE) !== true) bk_out(500, ['success' => false, 'message' => 'Could not create safety backup. Reset cancelled.']);
    try {
        backupAddString($safeZip, 'database.sql', bk_sql($pdo));
        $uploads = dirname(__DIR__) . '/uploads';
        $fileCount = 0;
        if (is_dir($uploads)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $rel = 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($uploads) + 1));
                if (bk_contains($rel, '/cache/') || bk_contains($rel, '/tmp/')) continue;
                backupAddFile($safeZip, $f->getPathname(), $rel);
                $fileCount++;
            }
        }
        backupAddString($safeZip, 'manifest.json', json_encode(['product' => 'Isla De Amor Wedding Planner', 'created_at' => date('c'), 'type' => 'pre-reset-safety', 'database_included' => true, 'uploaded_files_count' => $fileCount, 'created_by' => (int)$a['id']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        backupFinishArchive($safeZip, $safetyPath, ['database.sql', 'manifest.json'], $fileCount + 2);
    } catch (Throwable $e) {
        backupDiscardArchive($safeZip, $safetyPath);
        error_log('[Reset Safety Backup] ' . $e->getMessage());
        bk_out(500, ['success' => false, 'message' => 'Safety backup failed. Reset cancelled.']);
    }
    $resetTables = ['invitation_rsvps', 'payments', 'booking_items', 'bookings', 'booking_status_events', 'notifications', 'admin_notifications', 'messages', 'message_threads', 'invitations', 'favorites', 'user_settings', 'users'];
    $counts = [];
    try {
        foreach ($resetTables as $table) {
            $exists = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn();
            if (!$exists) continue;
            $counts[$table] = (int)$pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`')->fetchColumn();
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($resetTables as $table) {
            if (array_key_exists($table, $counts)) $pdo->exec('TRUNCATE TABLE `' . str_replace('`', '``', $table) . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        // Only customer profile images are removed. Catalog/gallery assets remain intact.
        $profileDir = dirname(__DIR__) . '/uploads/profiles';
        $profileFiles = 0;
        if (is_dir($profileDir)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($profileDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                if ($f->isFile() && !$f->isLink()) {
                    @unlink($f->getPathname());
                    $profileFiles++;
                } elseif ($f->isDir()) {
                    @rmdir($f->getPathname());
                }
            }
        }
        bk_audit($pdo, $a, 'reset_data', $safetyFile, 'success', 'Safety backup created; reset tables: ' . implode(',', $resetTables) . '; row counts: ' . json_encode($counts) . '; profile files removed=' . $profileFiles);
        bk_out(200, ['success' => true, 'message' => 'System test data was reset. Admin accounts, packages, services, website content and catalog images were preserved. A safety backup was created first.', 'safety_backup' => $safetyFile, 'deleted_counts' => $counts, 'profile_files_removed' => $profileFiles]);
    } catch (Throwable $e) {
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        } catch (Throwable $ignored) {
        }
        bk_audit($pdo, $a, 'reset_data', $safetyFile, 'failed', $e->getMessage());
        error_log('[System Reset] ' . $e->getMessage());
        bk_out(500, ['success' => false, 'message' => 'Reset failed partway through. The automatic safety backup is available: ' . $safetyFile . '. Restore it before retrying.']);
    }
}
if ($action === 'restore') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals(admin_csrf_token(), $token)) bk_out(419, ['success' => false, 'message' => 'Session expired.']);
    if (($_POST['confirm'] ?? '') !== 'RESTORE') bk_out(422, ['success' => false, 'message' => 'Type RESTORE to confirm this destructive operation.']);
    $file = basename((string)($_POST['file'] ?? ''));
    $path = $base . '/' . $file;
    $scope = (string)($_POST['scope'] ?? 'database');
    if (!in_array($scope, ['database', 'files', 'full'], true) || !preg_match('/^ida-backup-[a-zA-Z0-9_-]+\.zip$/', $file) || !is_file($path)) bk_out(404, ['success' => false, 'message' => 'Backup not found or invalid restore scope.']);
    if (!class_exists('ZipArchive')) bk_out(500, ['success' => false, 'message' => 'PHP ZipArchive extension is required.']);
    $src = new ZipArchive();
    if ($src->open($path) !== true) bk_out(422, ['success' => false, 'message' => 'Could not open backup archive.']);
    $hasSql = $src->locateName('database.sql') !== false;
    $hasUploads = false;
    $hasProject = false;
    for ($i = 0; $i < $src->numFiles; $i++) {
        $n = $src->getNameIndex($i);
        if (is_string($n) && bk_starts_with($n, 'uploads/')) $hasUploads = true;
        if (is_string($n) && bk_starts_with($n, 'project/')) $hasProject = true;
    }
    if (($scope === 'database' || $scope === 'full') && !$hasSql) {
        $src->close();
        bk_out(422, ['success' => false, 'message' => 'This archive does not contain a database backup.']);
    }
    if (($scope === 'files' || $scope === 'full') && !$hasUploads) {
        $src->close();
        bk_out(422, ['success' => false, 'message' => 'This archive does not contain uploaded files.']);
    }
    if ($scope === 'full' && !$hasProject) {
        $src->close();
        bk_out(422, ['success' => false, 'message' => 'This archive does not contain project source files.']);
    }
    // Safety snapshot before any destructive action.
    $safetyName = 'ida-backup-safety-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
    $safetyPath = $base . '/' . $safetyName;
    $safe = new ZipArchive();
    if ($safe->open($safetyPath, ZipArchive::CREATE) !== true) {
        $src->close();
        bk_out(500, ['success' => false, 'message' => 'Could not create safety backup; restore cancelled.']);
    }
    try {
        $safetyCount = 1; // manifest
        $safetyRequired = ['manifest.json'];
        if ($scope === 'database' || $scope === 'full') {
            backupAddString($safe, 'database.sql', bk_sql($pdo));
            $safetyCount++;
            $safetyRequired[] = 'database.sql';
        }
        if ($scope === 'files' || $scope === 'full') {
            $uploads = dirname(__DIR__) . '/uploads';
            if (is_dir($uploads)) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if ($f->isFile()) { backupAddFile($safe, $f->getPathname(), 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($uploads) + 1))); $safetyCount++; }
                }
            }
        }
        if ($scope === 'full') {
            $projectRoot = dirname(__DIR__);
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) continue;
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($projectRoot) + 1));
                $first = explode('/', $rel)[0];
                if (in_array($first, ['storage', 'uploads', '.git', 'node_modules', 'vendor'], true) || bk_starts_with($rel, '.env')) continue;
                backupAddFile($safe, $f->getPathname(), 'project/' . $rel);
                $safetyCount++;
            }
        }
        backupAddString($safe, 'manifest.json', json_encode(['type' => 'pre-restore-safety', 'created_at' => date('c'), 'source' => $file], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        backupFinishArchive($safe, $safetyPath, $safetyRequired, $safetyCount);
    } catch (Throwable $e) {
        backupDiscardArchive($safe, $safetyPath);
        $src->close();
        bk_out(500, ['success' => false, 'message' => 'Safety backup failed. Restore cancelled.']);
    }
    try {
        if ($scope === 'database' || $scope === 'full') {
            $sqlStream = $src->getStream('database.sql');
            if (!$sqlStream) throw new RuntimeException('Database SQL file could not be read.');
            $sql = stream_get_contents($sqlStream);
            fclose($sqlStream);
            // Split SQL only at semicolons outside quoted strings/identifiers.
            $statements = [];
            $buffer = '';
            $quote = '';
            $escape = false;
            $len = strlen($sql);
            for ($i = 0; $i < $len; $i++) {
                $ch = $sql[$i];
                $buffer .= $ch;
                if ($quote !== '') {
                    if ($escape) {
                        $escape = false;
                        continue;
                    }
                    if ($ch === '\\' && $quote !== '`') {
                        $escape = true;
                        continue;
                    }
                    if ($ch === $quote) {
                        if ($i + 1 < $len && $sql[$i + 1] === $quote) {
                            $buffer .= $sql[++$i];
                            continue;
                        }
                        $quote = '';
                    }
                    continue;
                }
                if ($ch === "'" || $ch === '"' || $ch === '`') {
                    $quote = $ch;
                    continue;
                }
                if ($ch === ';') {
                    if (trim($buffer) !== '') $statements[] = trim($buffer);
                    $buffer = '';
                }
            }
            if (trim($buffer) !== '') $statements[] = trim($buffer);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($statements as $statement) {
                if ($statement !== '') $pdo->exec($statement);
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        if ($scope === 'files' || $scope === 'full') {
            $uploads = dirname(__DIR__) . '/uploads';
            for ($i = 0; $i < $src->numFiles; $i++) {
                $name = $src->getNameIndex($i);
                if (!is_string($name) || !bk_starts_with($name, 'uploads/')) continue;
                $relative = substr($name, 8);
                $parts = explode('/', $relative);
                if ($relative === '' || in_array('..', $parts, true) || bk_starts_with($relative, '/')) continue;
                $dest = $uploads . '/' . $relative;
                if (str_ends_with($name, '/')) {
                    if (!is_dir($dest)) mkdir($dest, 0755, true);
                    continue;
                }
                $dir = dirname($dest);
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $in = $src->getStream($name);
                if (!$in) continue;
                $out = fopen($dest, 'wb');
                if (!$out) {
                    fclose($in);
                    continue;
                }
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
            }
        }
        if ($scope === 'full') {
            $projectRoot = dirname(__DIR__);
            for ($i = 0; $i < $src->numFiles; $i++) {
                $name = $src->getNameIndex($i);
                if (!is_string($name) || !bk_starts_with($name, 'project/')) continue;
                $relative = substr($name, 8);
                $parts = explode('/', $relative);
                $first = $parts[0] ?? '';
                if ($relative === '' || in_array('..', $parts, true) || bk_starts_with($relative, '/') || in_array($first, ['storage', 'uploads', '.git', 'node_modules', 'vendor'], true) || bk_starts_with($relative, '.env')) continue;
                $dest = $projectRoot . '/' . $relative;
                $dir = dirname($dest);
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $in = $src->getStream($name);
                if (!$in) continue;
                $out = fopen($dest, 'wb');
                if (!$out) {
                    fclose($in);
                    continue;
                }
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
            }
        }
        $src->close();
        bk_audit($pdo, $a, 'restore', $file, 'success', 'scope=' . $scope . '; safety=' . $safetyName);
        bk_out(200, ['success' => true, 'message' => 'Restore completed. A pre-restore safety backup was created: ' . $safetyName, 'safety_backup' => $safetyName]);
    } catch (Throwable $e) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        $src->close();
        bk_audit($pdo, $a, 'restore', $file, 'failed', $e->getMessage());
        error_log('Backup restore failed: ' . $e->getMessage());
        bk_out(500, ['success' => false, 'message' => 'Restore failed. Your pre-restore safety backup is ' . $safetyName . '. Check the PHP error log before retrying.']);
    }
}
bk_out(400, ['success' => false, 'message' => 'Unknown action.']);
