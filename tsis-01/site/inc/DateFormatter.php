<?php
/**
 * DateFormatter: the "social network" date line of FR-02, without the intl extension.
 * Month and weekday names and the pattern come from lang/*.php:
 *   en  Sunday, December 6th, 2026 · 8:13pm
 *   kk  6 желтоқсан 2026, жексенбі · 20:13
 *   ru  воскресенье, 6 декабря 2026 · 20:13
 * The database stores UTC; everything shown is Asia/Almaty time.
 * assets/editor.js implements the same tokens for the live preview.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class DateFormatter
{
    private const DB_FORMAT = 'Y-m-d H:i:s';

    /** Settings for one language (from the language file). */
    public static function config(?string $lang = null): array
    {
        $lang = $lang ?? lang();
        return [
            'format' => (string) I18n::get('date.format', $lang),
            'months' => t_list('date.months', $lang),
            'weekdays' => t_list('date.weekdays', $lang),
            'am' => (string) I18n::get('date.am', $lang),
            'pm' => (string) I18n::get('date.pm', $lang),
        ];
    }

    /** Date line for a UTC database value, in the current language. */
    public static function postLine(string $utc, ?string $lang = null): string
    {
        $local = self::toLocal($utc);
        return $local === null ? '' : self::format($local, self::config($lang));
    }

    public static function format(DateTimeImmutable $dt, array $cfg): string
    {
        $day = (int) $dt->format('j');
        $hour = (int) $dt->format('G');
        $minute = $dt->format('i');
        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;
        $tokens = [
            '{weekday}' => $cfg['weekdays'][(int) $dt->format('w')] ?? '',
            '{day}' => (string) $day,
            '{dayOrdinal}' => $day . self::englishOrdinal($day),
            '{month}' => $cfg['months'][(int) $dt->format('n') - 1] ?? '',
            '{year}' => $dt->format('Y'),
            '{time24}' => $dt->format('H') . ':' . $minute,
            '{time12}' => $hour12 . ':' . $minute . ($hour < 12 ? $cfg['am'] : $cfg['pm']),
        ];
        // No line break around the dot: the time never sits alone on a new line.
        return str_replace(' · ', "\u{00A0}·\u{00A0}", strtr((string) $cfg['format'], $tokens));
    }

    /** 1st, 2nd, 3rd, 4th ... 11th, 12th, 13th ... 21st. */
    public static function englishOrdinal(int $day): string
    {
        if ($day % 100 >= 11 && $day % 100 <= 13) {
            return 'th';
        }
        return match ($day % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }

    /** ISO 8601 with offset for <time datetime="...">. */
    public static function iso(string $utc): string
    {
        $local = self::toLocal($utc);
        return $local === null ? '' : $local->format(DATE_ATOM);
    }


    private static function toLocal(string $utc): ?DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('!' . self::DB_FORMAT, substr($utc, 0, 19), new DateTimeZone('UTC'));
        return $dt === false ? null : $dt->setTimezone(new DateTimeZone(APP_TIMEZONE));
    }
}
