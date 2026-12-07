<?php
/**
 * i18n: picks the language (?lang= → cookie → browser → English) and reads texts from lang/*.php.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class I18n
{
    /** Order of the language switch. */
    public const LANGS = ['kk', 'ru', 'en'];
    /** FR-09: order used when the current language version of a post is missing. */
    public const COOKIE = 'lang';
    public const COOKIE_SECONDS = 31536000; // one year (FR-05)
    public const LABELS = [
        'kk' => ['short' => 'ҚАЗ', 'name' => 'Қазақша'],
        'ru' => ['short' => 'РУС', 'name' => 'Русский'],
        'en' => ['short' => 'ENG', 'name' => 'English'],
    ];

    private static string $lang = 'en';
    /** @var array<string, array<string, mixed>> */
    private static array $files = [];

    public static function init(): void
    {
        $requested = $_GET['lang'] ?? null;
        $cookie = $_COOKIE[self::COOKIE] ?? null;

        if (is_string($requested) && self::isSupported($requested)) {
            $lang = $requested;
            if ($cookie !== $lang) {
                setcookie(self::COOKIE, $lang, [
                    'expires' => time() + self::COOKIE_SECONDS,
                    'path' => cookie_path(),
                    'secure' => cookie_secure(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        } elseif (is_string($cookie) && self::isSupported($cookie)) {
            $lang = $cookie;
        } else {
            $lang = self::fromAcceptLanguage((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        }
        self::$lang = $lang;
    }

    public static function isSupported(string $code): bool
    {
        return in_array($code, self::LANGS, true);
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    /** Value for a key in the given language, falling back to English, then null. */
    public static function get(string $key, ?string $lang = null): mixed
    {
        $lang = $lang ?? self::$lang;
        $strings = self::load($lang);
        if (array_key_exists($key, $strings)) {
            return $strings[$key];
        }
        $english = self::load('en');
        return $english[$key] ?? null;
    }

    /** @return array<string, mixed> */
    private static function load(string $lang): array
    {
        if (!self::isSupported($lang)) {
            $lang = 'en';
        }
        if (!isset(self::$files[$lang])) {
            $data = require BLOG_ROOT . '/lang/' . $lang . '.php';
            self::$files[$lang] = is_array($data) ? $data : [];
        }
        return self::$files[$lang];
    }

    private static function fromAcceptLanguage(string $header): string
    {
        $best = 'en';
        $bestQ = 0.0;
        foreach (explode(',', $header) as $part) {
            $bits = explode(';', trim($part));
            $code = strtolower(substr(trim($bits[0]), 0, 2));
            $q = 1.0;
            foreach (array_slice($bits, 1) as $param) {
                $param = trim($param);
                if (str_starts_with($param, 'q=')) {
                    $q = (float) substr($param, 2);
                }
            }
            if (self::isSupported($code) && $q > $bestQ) {
                $best = $code;
                $bestQ = $q;
            }
        }
        return $best;
    }
}

/** Current language code: kk, ru or en. */
function lang(): string
{
    return I18n::lang();
}

/** Translated text; {name} placeholders are replaced with $params (escape the result when printing). */
function t(string $key, array $params = []): string
{
    $value = I18n::get($key);
    if (!is_string($value)) {
        return $key;
    }
    foreach ($params as $name => $param) {
        $value = str_replace('{' . $name . '}', (string) $param, $value);
    }
    return $value;
}

/** Translated list of strings (paragraphs, list items, month names ...). */
function t_list(string $key, ?string $lang = null): array
{
    $value = I18n::get($key, $lang);
    return is_array($value) ? array_values($value) : [];
}

/** The current address with ?lang= set to $code, so the same page opens in the new language (FR-05). */
function lang_switch_url(string $code): string
{
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $path = '/' . ltrim($path, '/'); // never "//host" (protocol-relative)
    $query = [];
    foreach ($_GET as $name => $value) {
        // "i" is added by InfinityFree's bot check (?i=1); it is not ours, so it is not carried over.
        if (is_string($name) && is_string($value) && $name !== 'i') {
            $query[$name] = $value;
        }
    }
    $query['lang'] = $code;
    return $path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
