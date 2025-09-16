<?php
// Basic configuration for the KruTiw-Test platform.
// Update the DSN, username, and password below to match your database server.

// Example for MySQL/MariaDB:
// define('DB_DSN', 'mysql:host=localhost;dbname=krutew_test;charset=utf8mb4');
// define('DB_USER', 'your_username');
// define('DB_PASS', 'your_password');

// Example for SQLite (default for quick evaluation):
define('DB_DSN', 'sqlite:' . __DIR__ . '/../data/krutew_test.sqlite');
define('DB_USER', null);
define('DB_PASS', null);

// Application level constants
const APP_NAME = 'KruTiw-Test';
const APP_VERSION = '1.0.0';
const APP_LOCALE = 'th_TH';
const APP_TIMEZONE = 'Asia/Bangkok';

// Ensure the timezone is always set for date handling
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set(APP_TIMEZONE);
}

// Enable strict error reporting during development
error_reporting(E_ALL);
ini_set('display_errors', '1');
