<?php
/**
 * Small shared helpers: config, escaping, URLs, database, session, form errors, layout.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

/** Read a value from config.php. */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $loaded = require BLOG_ROOT . '/config.php';
        $config = is_array($loaded) ? $loaded : [];
    }
    return array_key_exists($key, $config) ? $config[$key] : $default;
}

/** Escape text for HTML content and attribute values. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Site-relative URL, respecting base_path from config.php. */
function url(string $path = '', array $query = []): string
{
    $base = rtrim((string) config('base_path', ''), '/');
    $result = $base . '/' . ltrim($path, '/');
    if ($query !== []) {
        $result .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    return $result;
}

/** URL of a file in assets/ with a version so browsers can cache it for a long time. */
function asset(string $file): string
{
    $path = BLOG_ROOT . '/assets/' . $file;
    $version = is_file($path) ? (string) filemtime($path) : '1';
    return url('assets/' . $file, ['v' => $version]);
}

function redirect(string $location, int $status = 302): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $location, true, $status);
    exit;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    // InfinityFree terminates TLS in front of PHP and passes the original scheme in this header.
    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** Cookies get the Secure flag on HTTPS and always when force_https is on. */
function cookie_secure(): bool
{
    return is_https() || (bool) config('force_https', false);
}

function cookie_path(): string
{
    $base = rtrim((string) config('base_path', ''), '/');
    return $base === '' ? '/' : $base . '/';
}

function force_https_if_needed(): void
{
    if (!config('force_https', false) || is_https() || PHP_SAPI === 'cli') {
        return;
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
        return;
    }
    $uri = '/' . ltrim((string) ($_SERVER['REQUEST_URI'] ?? '/'), '/');
    redirect('https://' . $host . $uri, 301);
}

function send_security_headers(): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Cookie, Accept-Language'); // same URL, different language (review finding 10)
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
    // Post images may come from other https sites (FR-08); everything else is same-origin only.
    // Admin area only: the photo upload asks OpenStreetMap (Nominatim) for the place name of the photo's GPS point.
    $isAdminArea = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/');
    $connect = $isAdminArea ? "connect-src 'self' https://nominatim.openstreetmap.org; " : '';
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https:; script-src 'self'; " . $connect
        . "style-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/** Admin pages and pages with personal data must not be cached. */
function send_no_store(): void
{
    header('Cache-Control: no-store, max-age=0');
}

function client_ip(): string
{
    // REMOTE_ADDR only: forwarded headers can be faked by the client.
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return substr($ip, 0, 45);
}

/** Character length (not bytes), works without mbstring as well. */
function str_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    return (int) preg_match_all('/./su', $value);
}

function str_cut(string $value, int $max): string
{
    if (str_length($value) <= $max) {
        return $value;
    }
    if (function_exists('mb_substr')) {
        return rtrim(mb_substr($value, 0, $max - 1, 'UTF-8')) . '…';
    }
    preg_match('/^.{0,' . ($max - 1) . '}/su', $value, $m);
    return rtrim($m[0] ?? '') . '…';
}

/** Read a POST field as a string (arrays and missing fields become ''). */
function post_string(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

/** Current time in UTC in the format stored in the database. */
function utc_now(int $offsetSeconds = 0): string
{
    return gmdate('Y-m-d H:i:s', time() + $offsetSeconds);
}

/** Shared PDO connection. The DSN comes from config.php (SQLite locally, MySQL on the host). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = (string) config('db_dsn', '');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ];
    if (str_starts_with($dsn, 'mysql:')) {
        $options[PDO::ATTR_EMULATE_PREPARES] = false; // real prepared statements
    }
    $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options);
    return $pdo;
}

/**
 * Start the session with safe cookie settings (NFR-05) and end it after 30 minutes without activity.
 * Only pages with forms call this, so ordinary visitors get no session cookie.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) SESSION_IDLE_SECONDS);
    session_name('kblog_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => cookie_path(),
        'secure' => cookie_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_activity']) && $now - (int) $_SESSION['last_activity'] > SESSION_IDLE_SECONDS) {
        $wasAdmin = !empty($_SESSION['admin']);
        $_SESSION = [];
        session_regenerate_id(true);
        session_expired($wasAdmin);
    }
    $_SESSION['last_activity'] = $now;
}

/** Remembers during this request whether an admin session just timed out. */
function session_expired(?bool $set = null): bool
{
    static $expired = false;
    if ($set !== null) {
        $expired = $set;
    }
    return $expired;
}

/** Text excerpt of sanitized post HTML, for meta descriptions. */
function excerpt(string $html, int $max = 160): string
{
    // A space where a block ends, so "<h3>Title</h3><p>Text" does not become "TitleText".
    $html = (string) preg_replace('#<(br|/p|/li|/h3|/blockquote|/pre|/ul|/ol)\b[^>]*>#i', ' ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    return str_cut($text, $max);
}

/** JSON for <script type="application/json"> blocks, safe against "</script>". */
function json_for_html(mixed $data): string
{
    return (string) json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );
}

/**
 * Error summary box at the top of a form, or '' when there are no errors. $errors maps field ids to
 * messages in the order they are shown; 'form' has no field and is shown without a link.
 * $targets maps other keys without a field of the same id to the field the link should open.
 */
function error_summary(array $errors, string $heading, array $targets = []): string
{
    if ($errors === []) {
        return '';
    }
    $items = '';
    foreach ($errors as $field => $message) {
        if ($field === 'form') {
            $items .= '<li>' . e($message) . '</li>';
        } else {
            $items .= '<li><a href="#' . e($targets[$field] ?? $field) . '">' . e($message) . '</a></li>';
        }
    }
    return '<div class="error-summary" role="alert" tabindex="-1" id="error-summary">'
        . '<h2>' . e($heading) . '</h2><ul>' . $items . '</ul></div>';
}

/** Error text under a field (id "<field>-error"), or '' when the field has no error. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>'
        : '';
}

/** aria-describedby (hint, then error) and aria-invalid attributes for an input, with a leading space. */
function field_aria(array $errors, string $field, string $hintId = ''): string
{
    $hasError = isset($errors[$field]);
    $ids = trim($hintId . ($hasError ? ' ' . $field . '-error' : ''));
    $attr = $ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '';
    return $attr . ($hasError ? ' aria-invalid="true"' : '');
}

/**
 * Layout. $page keys: title, description, active (blog|gallery|about|contact|privacy),
 * admin (bool), logged_in (bool), noindex (bool), scripts (list of asset file names).
 */
function page_header(array $page): void
{
    require BLOG_ROOT . '/inc/header.php';
}

function page_footer(array $page = []): void
{
    require BLOG_ROOT . '/inc/footer.php';
}

/** Show the 404 page in the current language and stop. */
function render_404(): void
{
    while (ob_get_level() > 1) {
        ob_end_clean();
    }
    if (ob_get_level() === 1) {
        ob_clean();
    }
    require BLOG_ROOT . '/404.php';
    exit;
}

/** One post as an article: the date line on top is the heading (FR-02), then the text. */
function render_post(array $post, bool $single): void
{
    $id = (int) $post['id'];
    $headingTag = $single ? 'h1' : 'h2';
    $titleId = 'post-title-' . $id;
    $body = Sanitizer::clean((string) $post['body']);
    if ($single) {
        // Review finding 8 / W3C: on the post page the date is h1, so <h3> in the text becomes <h2>
        // (no skipped heading level). The sanitizer writes tags in one form, so this replace is safe.
        $body = str_replace(['<h3>', '</h3>'], ['<h2>', '</h2>'], $body);
    }
    $time = '<time datetime="' . e(DateFormatter::iso((string) $post['published_at'])) . '">'
        . e(DateFormatter::postLine((string) $post['published_at'])) . '</time>';
    ?>
    <article class="post-card" aria-labelledby="<?= e($titleId) ?>">
        <<?= $headingTag ?> id="<?= e($titleId) ?>" class="post-date post-date-heading">
            <?= $time /* the date is not a link (owner's wish); it is underlined by CSS */ ?>
        </<?= $headingTag ?>>
        <div class="post-body"><?= $body /* sanitized by Sanitizer::clean; shown as written, in any language */ ?></div>
    </article>
    <?php
}

/** Place typed in the photo form: one line, no control characters. '' means "unknown". */
function clean_place(string $value): string
{
    return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\p{Cc}/u', ' ', $value)));
}

/** "Place: Almaty" or "Place unknown", in the current language. */
function photo_place(array $photo): string
{
    $place = (string) $photo['place'];
    return $place === '' ? t('photo.place_unknown') : t('photo.place', ['place' => $place]);
}

/** Alt text of a photo, made from its place and date (both fields of the upload form). */
function photo_alt(array $photo): string
{
    $date = DateFormatter::postLine((string) $photo['published_at']);
    $place = (string) $photo['place'];
    return $place === '' ? t('photo.alt', ['date' => $date]) : t('photo.alt_place', ['place' => $place, 'date' => $date]);
}

/**
 * Image tag for a photo: the square thumbnail or the full photo. $alt '' is allowed only for
 * a picture next to text that says the same (for example the avatar next to the name).
 */
function photo_img(array $photo, bool $thumb, string $alt, string $class = '', bool $lazy = true): string
{
    $file = (string) ($thumb ? $photo['thumb'] : $photo['file']);
    $w = max(1, (int) $photo['width']);
    $h = max(1, (int) $photo['height']);
    if ($thumb) { // the thumbnail is the whole photo made smaller, so it keeps the same shape
        $scale = min(1, ImageStore::THUMB_SIZE / max($w, $h));
        $w = max(1, (int) round($w * $scale));
        $h = max(1, (int) round($h * $scale));
    }
    $size = ' width="' . $w . '" height="' . $h . '"';
    // ?v= changes when the file is written again, so browsers do not keep an old copy.
    $path = ImageStore::dir() . '/' . $file;
    $src = ImageStore::url($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
    return '<img alt="' . e($alt) . '" src="' . e($src) . '"' . $size
        . ($class !== '' ? ' class="' . e($class) . '"' : '')
        . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
}

/** The avatar chosen in admin/photos.php, or '' when there is none. Empty alt: the name is right next to it. */
function avatar_img(string $class): string
{
    $photo = (new PhotoRepository(db()))->avatar();
    return $photo === null ? '' : photo_img($photo, true, '', $class, false);
}

function handle_exception(Throwable $ex): void
{
    error_log((string) $ex);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    try {
        $lang = lang();
        $title = t('error.server_title');
        $text = t('error.server_text');
        $home = t('notfound.home');
    } catch (Throwable $ignored) {
        $lang = 'en';
        $title = 'Something went wrong';
        $text = 'Please try again later.';
        $home = 'Home';
    }
    echo '<!DOCTYPE html><html lang="' . e($lang) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . e($title) . '</title></head><body><main><h1>' . e($title) . '</h1><p>' . e($text) . '</p>'
        . '<p><a href="' . e(url()) . '">' . e($home) . '</a></p>';
    if (config('debug', false)) {
        echo '<pre>' . e((string) $ex) . '</pre>';
    }
    echo '</main></body></html>';
}
