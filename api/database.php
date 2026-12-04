<?php
/**
 * ISLA DE AMOR — DATABASE COMPATIBILITY WRAPPER
 * File: api/database.php
 */

require_once __DIR__ . '/../config/database.php';

if (!function_exists('serviceCatalogDb')) {
    function serviceCatalogDb(): PDO
    {
        return app_db();
    }
}

if (!function_exists('islaDatabase')) {
    function islaDatabase(): PDO
    {
        return app_db();
    }
}
