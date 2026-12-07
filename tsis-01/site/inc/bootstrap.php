<?php
/**
 * Loaded first by every page: config, time zone, helpers, classes, security headers, language.
 */
declare(strict_types=1);

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

define('BLOG_ROOT', dirname(__DIR__));
// Fixed UTC+5 (Almaty since March 2024). Etc/GMT-5 does not depend on the host's tz data (review finding 4).
const APP_TIMEZONE = 'Etc/GMT-5';
const SESSION_IDLE_SECONDS = 1800;      // NFR-05: session ends after 30 minutes without activity
const LOGIN_MAX_FAILURES = 5;           // NFR-05: 5 wrong passwords ...
const LOGIN_BLOCK_SECONDS = 900;        // ... block that IP for 15 minutes
const OWNER_EMAIL = 'karimaliyev@proton.me';

if (!is_file(BLOG_ROOT . '/config.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "config.php is missing. Copy config.example.php to config.php and fill it in (see README.md).\n";
    exit;
}

date_default_timezone_set(APP_TIMEZONE);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

require BLOG_ROOT . '/inc/helpers.php';
require BLOG_ROOT . '/inc/i18n.php';
require BLOG_ROOT . '/inc/DateFormatter.php';
require BLOG_ROOT . '/inc/Sanitizer.php';
require BLOG_ROOT . '/inc/Csrf.php';
require BLOG_ROOT . '/inc/Auth.php';
require BLOG_ROOT . '/inc/PostRepository.php';
require BLOG_ROOT . '/inc/MessageRepository.php';
require BLOG_ROOT . '/inc/PhotoRepository.php';
require BLOG_ROOT . '/inc/ImageStore.php';

error_reporting(E_ALL);
ini_set('display_errors', config('debug', false) ? '1' : '0');

// Buffer output so headers (cookies, redirects) can still be sent and errors can replace a half page.
ob_start();
set_exception_handler('handle_exception');

force_https_if_needed();
send_security_headers();
I18n::init();
