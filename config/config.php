<?php
// Конфигурационен файл

// Настройки на базата данни
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'finance_tracker');
define('DB_PORT', 3307);

// Настройки на приложението
define('APP_NAME', 'Finance Tracker');

// Конфигурация на сесията
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Показване на грешки - изключи в продукция
error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Europe/Sofia');

// Валута
define('CURRENCY', 'лв.');
?>

