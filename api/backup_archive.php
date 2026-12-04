<?php
declare(strict_types=1);

/** Fail closed if a ZIP entry cannot be added. */
function backupAddString(ZipArchive $zip, string $name, string $contents): void
{
    if (!@$zip->addFromString($name, $contents)) {
        throw new RuntimeException('Could not add an entry to the backup archive.');
    }
}

function backupAddFile(ZipArchive $zip, string $path, string $name): void
{
    if (!@$zip->addFile($path, $name)) {
        throw new RuntimeException('Could not add a file to the backup archive.');
    }
}

/** Close, reopen and read every entry before reporting a backup as successful. */
function backupFinishArchive(ZipArchive $zip, string $path, array $required, int $expectedCount): void
{
    if (!@$zip->close()) {
        throw new RuntimeException('Could not finish writing the backup archive.');
    }
    $check = new ZipArchive();
    if (@$check->open($path, ZipArchive::CHECKCONS) !== true) {
        throw new RuntimeException('Could not reopen the backup archive.');
    }
    try {
        if ($check->numFiles !== $expectedCount) {
            throw new RuntimeException('The backup archive is missing entries.');
        }
        foreach ($required as $name) {
            if ($check->locateName($name) === false) {
                throw new RuntimeException('The backup archive is missing a required entry.');
            }
        }
        for ($i = 0; $i < $check->numFiles; $i++) {
            $entry = $check->statIndex($i);
            if (!is_array($entry) || !isset($entry['name'], $entry['size'], $entry['crc'])) {
                throw new RuntimeException('Could not inspect a backup entry.');
            }
            $stream = @$check->getStream($entry['name']);
            if ($stream === false) {
                throw new RuntimeException('Could not read a backup entry.');
            }
            $hash = hash_init('crc32b');
            $size = 0;
            try {
                while (!feof($stream)) {
                    $chunk = @fread($stream, 65536);
                    if ($chunk === false || ($chunk === '' && !feof($stream))) {
                        throw new RuntimeException('Could not read a backup entry completely.');
                    }
                    $size += strlen($chunk);
                    hash_update($hash, $chunk);
                }
            } finally {
                fclose($stream);
            }
            if ($size !== (int)$entry['size'] || hash_final($hash) !== sprintf('%08x', $entry['crc'])) {
                throw new RuntimeException('A backup entry failed its integrity check.');
            }
        }
    } finally {
        $check->close();
    }
}

function backupDiscardArchive(ZipArchive $zip, string $path): void
{
    try { @$zip->close(); } catch (Throwable $ignored) {}
    if (is_file($path)) @unlink($path);
}
