<?php
/**
 * Router for the PHP built-in server only (local development):
 *     php -S localhost:8000 router.php
 * It does what .htaccess does on Apache: private folders and files give 404, uploads/ serves only photos,
 * and unknown addresses show 404.php. Denied by .htaccess on the real host.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = rawurldecode((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));

$private = preg_match('#^/(inc|lang|sql|data)(/|$)#', $path)
    || (preg_match('#^/uploads(/|$)#', $path) && !preg_match('#^/uploads/[a-f0-9]{32}(-thumb)?\.(jpg|png|webp)$#', $path))
    || preg_match('#(^|/)\.#', $path)
    || preg_match('#^/(config|config\.example|router)\.php$#', $path)
    || preg_match('#\.(sql|sqlite|sqlite3|db|md|puml|log|bak|swp)$#i', $path);

if (!$private) {
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file)) {
        return false; // let the built-in server run or serve the file
    }
    if (is_dir($file) && is_file(rtrim($file, '/') . '/index.php')) {
        return false; // directory index (/ and /admin/)
    }
}

require __DIR__ . '/404.php';
return true;
