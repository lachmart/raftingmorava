<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Website category (Zahraniční / České / Školní výlety, Firemní programy) – a program's main section.
class Category extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    protected $fillable = ['name', 'slug', 'intro', 'seo_title', 'seo_description', 'cover', 'sort'];

    protected $casts = [
        'name' => 'array',
        'slug' => 'array',
        'intro' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'cover' => 'array',
        'sort' => 'integer',
    ];

    protected static function webImageFields(): array
    {
        return ['cover' => 'single'];
    }

    public function programs(): HasMany
    {
        return $this->hasMany(TripProgram::class, 'web_category_id');
    }

    /** Select options: id => Czech name, in menu order. */
    public static function options(): array
    {
        return static::orderBy('sort')->get()->mapWithKeys(fn (self $c) => [$c->id => $c->translated('name')])->all();
    }
}
