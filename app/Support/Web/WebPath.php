<?php

namespace App\Support\Web;

use App\Models\Category;
use App\Models\News;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Models\WebPage;
use Illuminate\Database\Eloquent\Model;

// Paths on the website – the same structure as the current WordPress site; English under /en.
final class WebPath
{
    public static function for(Model $record, string $lang = 'cs'): ?string
    {
        $slug = method_exists($record, 'translated') ? $record->translated('slug', $lang) : null;
        if (blank($slug)) {
            return null;
        }

        $path = match (true) {
            $record instanceof TripProgram => "/vylety/{$slug}/",
            $record instanceof News => "/aktuality/{$slug}/",
            $record instanceof Category, $record instanceof WebPage => "/{$slug}/",
            default => null,
        };

        return $path === null ? null : ($lang === 'en' ? '/en' : '').$path;
    }

    public static function url(?string $path): ?string
    {
        $base = SiteSetting::current()->web_url;

        return $path && filled($base) ? rtrim($base, '/').$path : null;
    }

    /** Whether the record is visible on the website (categories always are). */
    public static function isPublic(Model $record): bool
    {
        return match (true) {
            $record instanceof TripProgram, $record instanceof WebPage => (bool) $record->published,
            $record instanceof News => $record->published_at !== null && $record->published_at->lte(now()),
            $record instanceof Category => true,
            default => false,
        };
    }
}
