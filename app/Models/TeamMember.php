<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Model;

// Team member on the website. Phone and e-mail are public once filled in.
class TeamMember extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    protected $fillable = ['name', 'role', 'photo', 'phone', 'email', 'sort', 'published'];

    protected $casts = [
        'role' => 'array',
        'photo' => 'array',
        'sort' => 'integer',
        'published' => 'boolean',
    ];

    protected static function webImageFields(): array
    {
        return ['photo' => 'single'];
    }
}
