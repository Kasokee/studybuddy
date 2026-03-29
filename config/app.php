<?php
/**
 * StudyBuddy – Application Configuration
 */

define('APP_NAME',    'StudyBuddy');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     'development');   // 'production' | 'development'

// Base URL — change this to match your server setup
// Examples:
//   Local XAMPP : 'http://localhost/studybuddy_v2/public'
//   Production  : 'https://studybuddy.school.edu'
define('BASE_URL', 'http://localhost/studybuddy/public');

// Absolute path to project root (auto-detected)
define('ROOT_PATH',   dirname(__DIR__));
define('APP_PATH',    ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('VIEW_PATH',   APP_PATH  . '/views');
define('STORAGE_PATH',ROOT_PATH . '/storage');

// Session config
define('SESSION_NAME',    'studybuddy_session');
define('SESSION_TIMEOUT', 7200); // seconds (2 hours)

// Pagination
define('ITEMS_PER_PAGE', 15);

// Error display (set false in production)
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('log_errors',     1);
    ini_set('error_log',      STORAGE_PATH . '/logs/error.log');
}