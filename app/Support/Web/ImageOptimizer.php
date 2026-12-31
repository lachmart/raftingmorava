<?php

namespace App\Support\Web;

use GdImage;
use Throwable;

// Makes an uploaded website photo light: fits it into 1920 px, turns it upright, drops EXIF
// (including GPS) and compresses it. The browser usually shrinks the photo before the upload;
// this is the second step on the server.
final class ImageOptimizer
{
    public const MAX_SIDE = 1920;

    private const QUALITY = 82;

    /**
     * @return array{contents: string, extension: string}|null null = keep the original file
     */
    public static function optimize(string $file): ?array
    {
        try {
            return self::process($file);
        } catch (Throwable $e) {
            report($e); // an unusual photo must not block saving the form

            return null;
        }
    }

    private static function process(string $file): ?array
    {
        if (! extension_loaded('gd') || ! ($size = @getimagesize($file))) {
            return null;
        }

        [$width, $height, $type] = $size;
        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || ! self::fitsInMemory($width, $height)) {
            return null;
        }

        $image = @imagecreatefromstring(file_get_contents($file));
        if (! $image) {
            return null;
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $exif = $type === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($file) ?: []) : [];
        $image = self::upright($image, (int) ($exif['Orientation'] ?? 1));
        $image = self::fit($image);

        $result = match ($type) {
            IMAGETYPE_JPEG => ['contents' => self::jpeg($image), 'extension' => 'jpg'],
            IMAGETYPE_WEBP => ['contents' => self::encode($image, fn ($i) => imagewebp($i, null, self::QUALITY)), 'extension' => 'webp'],
            IMAGETYPE_PNG => self::png($image),
        };

        // Nothing gained and nothing to remove: keep the original pixels untouched.
        $hasMetadata = str_contains((string) file_get_contents($file, length: 65536), "Exif\0");
        if (! $hasMetadata && max($width, $height) <= self::MAX_SIDE && strlen($result['contents']) >= filesize($file)) {
            return null;
        }

        return $result;
    }

    /** Transparent pictures and flat logos stay PNG, photos saved as PNG become JPEG. */
    private static function png(GdImage $image): array
    {
        imagesavealpha($image, true);
        $png = ['contents' => self::encode($image, fn ($i) => imagepng($i, null, 9)), 'extension' => 'png'];
        if (self::hasTransparency($image)) {
            return $png;
        }

        $jpeg = ['contents' => self::jpeg($image), 'extension' => 'jpg'];

        return strlen($jpeg['contents']) < strlen($png['contents']) ? $jpeg : $png;
    }

    private static function jpeg(GdImage $image): string
    {
        imageinterlace($image, true);

        return self::encode($image, fn ($i) => imagejpeg($i, null, self::QUALITY));
    }

    private static function encode(GdImage $image, callable $write): string
    {
        ob_start();
        try {
            $write($image);
        } finally {
            $contents = ob_get_clean();
        }

        return $contents ?: throw new \RuntimeException('Image could not be encoded.');
    }

    private static function fit(GdImage $image): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = self::MAX_SIDE / max($width, $height);
        if ($scale >= 1) {
            return $image;
        }

        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $image, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        return $target;
    }

    private static function upright(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate() turns counter-clockwise.
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    private static function hasTransparency(GdImage $image): bool
    {
        for ($y = 0, $h = imagesy($image); $y < $h; $y++) {
            for ($x = 0, $w = imagesx($image); $x < $w; $x++) {
                if ((imagecolorat($image, $x, $y) >> 24) & 0x7F) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Shared hosting has a memory limit; a huge original is stored as is rather than crash. */
    private static function fitsInMemory(int $width, int $height): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        // Decoded picture (~5 B per pixel), its rotated copy and room for the resized one.
        return $limit <= 0 || memory_get_usage() + $width * $height * 10 + 40 * 1024 * 1024 < $limit;
    }
}
