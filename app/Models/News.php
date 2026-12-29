<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// Website news item ("Aktuality"). Empty published_at = draft; a future date = scheduled.
class News extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    protected $table = 'news';

    protected $fillable = ['title', 'slug', 'perex', 'body', 'seo_title', 'seo_description', 'cover', 'published_at', 'old_url'];

    protected $casts = [
        'title' => 'array',
        'slug' => 'array',
        'perex' => 'array',
        'body' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'cover' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function webImageFields(): array
    {
        return ['cover' => 'single'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
