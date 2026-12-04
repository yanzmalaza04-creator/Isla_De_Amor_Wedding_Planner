<?php

/**
 * config/database.php
 * ---------------------------------------------------------------------------
 * Centralized PDO database connection.
 *
 * Credentials are read from environment variables when present, otherwise
 * they fall back to the standard XAMPP defaults (127.0.0.1 / root / empty
 * password / isla_de_amor). This means the project runs unchanged on a
 * default XAMPP install, while a production host can override the values
 * without editing this file.
 *
 * If a TCP connection is refused, the connection is retried over the local
 * MySQL unix socket. Some Linux/MariaDB installs authenticate the root user
 * through the socket only, so this keeps the app working there too.
 * ---------------------------------------------------------------------------
 */

if (!function_exists('app_db')) {
    function app_db(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $environment = defined('APP_ENV')
            ? APP_ENV
            : strtolower(trim((string) (getenv('APP_ENV') ?: 'development')));
        $productionConfig = [];
        if ($environment === 'production') {
            $productionConfigPath = __DIR__ . '/production.php';
            if (!is_file($productionConfigPath)) {
                throw new RuntimeException('Production database configuration file is missing.');
            }
            $productionConfig = require $productionConfigPath;
            if (!is_array($productionConfig)) {
                throw new RuntimeException('Production database configuration is invalid.');
            }
        }

        $hostValue = getenv('DB_HOST');
        $nameValue = getenv('DB_NAME');
        $userValue = getenv('DB_USER');
        $passValue = getenv('DB_PASS');
        $hostValue = ($hostValue === false || $hostValue === '') ? ($productionConfig['db_host'] ?? $hostValue) : $hostValue;
        $nameValue = ($nameValue === false || $nameValue === '') ? ($productionConfig['db_name'] ?? $nameValue) : $nameValue;
        $userValue = ($userValue === false || $userValue === '') ? ($productionConfig['db_user'] ?? $userValue) : $userValue;
        $passValue = ($passValue === false || $passValue === '') ? ($productionConfig['db_pass'] ?? $passValue) : $passValue;
        $portValue = $productionConfig['db_port'] ?? getenv('DB_PORT');

        if ($environment === 'production') {
            foreach (['DB_HOST' => $hostValue, 'DB_NAME' => $nameValue, 'DB_USER' => $userValue, 'DB_PASS' => $passValue] as $key => $value) {
                if ($value === false || trim($value) === '') {
                    throw new RuntimeException('Production database configuration is incomplete (' . $key . ').');
                }
            }
        }

        // XAMPP defaults are intentionally limited to local development.
        $host     = $hostValue ?: '127.0.0.1';
        $port     = $portValue ?: '3306';
        $dbname   = $nameValue ?: 'isla_de_amor';
        $username = $userValue ?: 'root';
        $password = $passValue === false ? '' : $passValue;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            // Fall back to the local unix socket (socket-auth MariaDB/MySQL).
            $socket = getenv('DB_SOCKET') ?: '/run/mysqld/mysqld.sock';

            if (file_exists($socket)) {
                try {
                    $socketDsn = "mysql:unix_socket={$socket};dbname={$dbname};charset=utf8mb4";
                    $pdo = new PDO($socketDsn, $username, $password, $options);
                } catch (PDOException $socketError) {
                    error_log('[DB] Connection failed (tcp): ' . $e->getMessage());
                    error_log('[DB] Connection failed (socket): ' . $socketError->getMessage());
                    throw $socketError;
                }
            } else {
                error_log('[DB] Connection failed: ' . $e->getMessage());
                throw $e;
            }
        }

        return $pdo;
    }
}
