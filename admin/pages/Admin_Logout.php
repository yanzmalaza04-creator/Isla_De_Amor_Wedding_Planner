<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/session.php';
session_destroy_all();
header('Location: Admin_Login.php');
exit;
