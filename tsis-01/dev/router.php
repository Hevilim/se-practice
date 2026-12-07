<?php
/**
 * LOCAL DEVELOPMENT ONLY - never upload this file (it lives outside site/ on purpose).
 *
 * Same as site/router.php, but every request from this computer is logged in as the owner,
 * so the admin area can be viewed without the password:
 *     cd tsis-01/site && php -S localhost:8000 ../dev/router.php
 * It works only under the PHP built-in server and only for requests from 127.0.0.1 / ::1.
 * Log out still works for one page view; the next admin page logs you in again.
 */
declare(strict_types=1);

$site = dirname(__DIR__) . '/site';
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

if (PHP_SAPI === 'cli-server' && in_array($ip, ['127.0.0.1', '::1'], true)
    && preg_match('#^/admin(/|$)#', $path) && !preg_match('#^/admin/log(in|out)\.php$#', $path)) {
    require_once $site . '/inc/bootstrap.php';
    start_session();
    if (empty($_SESSION['admin'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
    }
    $_SESSION['last_activity'] = time();
}

return require $site . '/router.php';
