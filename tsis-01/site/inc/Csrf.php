<?php
/**
 * Csrf: one random token per session, sent as a hidden field with every form that changes data (NFR-05).
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class Csrf
{
    public const FIELD = 'csrf_token';

    public static function token(): string
    {
        start_session();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e(self::token()) . '">';
    }

    public static function verify(mixed $token): bool
    {
        start_session();
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    /** Check the token of the current POST request. */
    public static function verifyRequest(): bool
    {
        return self::verify($_POST[self::FIELD] ?? null);
    }

    /** New token, for example after login. */
    public static function rotate(): void
    {
        start_session();
        unset($_SESSION['csrf_token']);
    }
}
