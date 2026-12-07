<?php
/**
 * ImageStore: checks an uploaded photo and saves it in uploads/ with the GD extension.
 *
 * Every photo is decoded and written again from the pixels, so nothing from the original file is kept:
 * no EXIF data (GPS position, phone model, time), no hidden code. JPEG photos are turned the right way up
 * first (EXIF orientation). The file names are random, so they cannot be guessed and cannot be ".php".
 * Two files are written: the photo (longest side at most FULL_SIZE) and a small copy of the whole photo
 * (longest side at most THUMB_SIZE). Nothing is cut off: the gallery shows it in a square with empty edges.
 */
declare(strict_types=1);
defined('BLOG_ROOT') || exit;

final class ImageStore
{
    public const MAX_BYTES = 10 * 1024 * 1024;      // 10 MB, the limit of InfinityFree
    public const MAX_PIXELS = 30_000_000;           // about 30 megapixels, so GD fits in the memory limit
    public const FULL_SIZE = 1600;
    public const THUMB_SIZE = 480;
    /** File names written by save(); also used by Sanitizer, router.php and uploads/.htaccess. */
    public const NAME_PATTERN = '[a-f0-9]{32}(?:-thumb)?\.(?:jpg|png|webp)';
    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    public static function dir(): string
    {
        return BLOG_ROOT . '/uploads';
    }

    /** Site-relative URL of a stored file, for example /uploads/<32 hex>.jpg */
    public static function url(string $file): string
    {
        return url('uploads/' . $file);
    }

    /** URL prefix of stored files; Sanitizer allows an img src with this prefix and a valid name. */
    public static function urlPrefix(): string
    {
        return url('uploads/');
    }

    /**
     * Check and save one entry of $_FILES.
     * @return array{file: string, thumb: string, width: int, height: int}|string  the saved files, or the
     *         language key of the error.
     */
    public static function save(mixed $upload): array|string
    {
        if (!is_array($upload) || !isset($upload['error']) || is_array($upload['error'])) {
            return 'photo.error_missing';
        }
        $error = (int) $upload['error'];
        if ($error === UPLOAD_ERR_NO_FILE) {
            return 'photo.error_missing';
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'photo.error_too_big';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $upload['tmp_name'])) {
            return 'photo.error_upload';
        }
        $tmp = (string) $upload['tmp_name'];
        if ((int) filesize($tmp) > self::MAX_BYTES) {
            return 'photo.error_too_big';
        }
        if (!function_exists('imagecreatetruecolor')) {
            return 'photo.error_no_gd';
        }
        $info = @getimagesize($tmp);
        if ($info === false || !isset(self::TYPES[$info[2]])) {
            return 'photo.error_type';
        }
        [$width, $height, $type] = $info;
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            return 'photo.error_too_big';
        }

        @ini_set('memory_limit', '256M'); // ignored where the host does not allow it
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_PNG => @imagecreatefrompng($tmp),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        };
        if (!$image instanceof GdImage) {
            return 'photo.error_type';
        }
        if ($type === IMAGETYPE_JPEG) {
            $image = self::orient($image, $tmp);
        }

        $ext = self::TYPES[$type];
        $name = bin2hex(random_bytes(16));
        $file = $name . '.' . $ext;
        $thumb = $name . '-thumb.' . $ext;
        if (!is_dir(self::dir()) && !@mkdir(self::dir(), 0755, true)) {
            return 'photo.error_upload';
        }

        $full = self::fit($image, self::FULL_SIZE);
        $small = self::fit($image, self::THUMB_SIZE);
        $ok = self::write($full, self::dir() . '/' . $file, $ext) && self::write($small, self::dir() . '/' . $thumb, $ext);
        $result = ['file' => $file, 'thumb' => $thumb, 'width' => imagesx($full), 'height' => imagesy($full)];
        unset($image, $full, $small);
        if (!$ok) {
            self::delete($file, $thumb);
            return 'photo.error_upload';
        }
        return $result;
    }

    /** Remove the files of a photo. Only names made by save() are touched. */
    public static function delete(string ...$files): void
    {
        foreach ($files as $file) {
            if (preg_match('/^' . self::NAME_PATTERN . '$/D', $file) && is_file(self::dir() . '/' . $file)) {
                @unlink(self::dir() . '/' . $file);
            }
        }
    }

    /** Turn a JPEG the right way up using its EXIF orientation (needs the exif extension; skipped without it). */
    private static function orient(GdImage $image, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270, // imagerotate turns counter-clockwise
            7, 8 => 90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated instanceof GdImage) {
                return $rotated;
            }
        }
        return $image;
    }

    /** A copy whose longest side is at most $max (never made bigger). */
    private static function fit(GdImage $image, int $max): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        return self::copy($image, 0, 0, $w, $h, $nw, $nh);
    }

    private static function copy(GdImage $src, int $x, int $y, int $w, int $h, int $nw, int $nh): GdImage
    {
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, $x, $y, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function write(GdImage $image, string $path, string $ext): bool
    {
        return match ($ext) {
            'jpg' => imagejpeg($image, $path, 85),
            'png' => imagepng($image, $path, 6),
            'webp' => function_exists('imagewebp') && imagewebp($image, $path, 85),
            default => false,
        };
    }
}
