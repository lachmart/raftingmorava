<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Model;

// Static website page (Co s sebou, Kontakt…). Named WebPage to avoid clashing with Filament's Page.
class WebPage extends Model
{
    use BumpsContentVersion, HasTranslatedFields;

    protected $table = 'pages';

    protected $fillable = ['title', 'slug', 'body', 'seo_title', 'seo_description', 'published'];

    protected $casts = [
        'title' => 'array',
        'slug' => 'array',
        'body' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'published' => 'boolean',
    ];
}
