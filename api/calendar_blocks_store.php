<?php
declare(strict_types=1);

/** Additive table used for admin blocked wedding dates. */
function ensureCalendarBlocksTable(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS wedding_date_blocks (
        wedding_date DATE NOT NULL,
        reason VARCHAR(255) NULL,
        blocked_by INT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (wedding_date),
        KEY idx_wedding_date_blocks_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
