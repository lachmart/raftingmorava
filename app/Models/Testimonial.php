<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Model;

// Customer review on the website.
class Testimonial extends Model
{
    use BumpsContentVersion, HasTranslatedFields;

    protected $fillable = ['author', 'text', 'sort', 'published'];

    protected $casts = [
        'text' => 'array',
        'sort' => 'integer',
        'published' => 'boolean',
    ];
}
