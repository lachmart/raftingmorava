<?php

namespace App\Support\Web;

use Illuminate\Support\Facades\Storage;

// Normalizes a stored website image to {path, width, height, alt: {cs, en}}. Dimensions come from
// getimagesize() – no image extension needed (resizing happens in the browser).
final class ImageMeta
{
    public static function fill(?array $image): ?array
    {
        $path = $image['path'] ?? null;
        if (blank($path)) {
            return null;
        }

        $file = Storage::disk('uploads')->path($path);
        $size = is_file($file) ? @getimagesize($file) : false;

        return [
            'path' => $path,
            'width' => $size[0] ?? ($image['width'] ?? null),
            'height' => $size[1] ?? ($image['height'] ?? null),
            'alt' => [
                'cs' => $image['alt']['cs'] ?? null,
                'en' => $image['alt']['en'] ?? null,
            ],
        ];
    }

    public static function fillMany(?array $images): array
    {
        return array_values(array_filter(array_map(
            fn ($image) => is_array($image) ? self::fill($image) : null,
            $images ?? [],
        )));
    }
}
