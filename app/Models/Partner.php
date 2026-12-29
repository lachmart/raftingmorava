<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Model;

// Partner logo/link on the website.
class Partner extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    protected $fillable = ['name', 'url', 'logo', 'sort', 'published'];

    protected $casts = [
        'logo' => 'array',
        'sort' => 'integer',
        'published' => 'boolean',
    ];

    protected static function webImageFields(): array
    {
        return ['logo' => 'single'];
    }
}
