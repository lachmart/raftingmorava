<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Model;

// One FAQ question on the website.
class FaqItem extends Model
{
    use BumpsContentVersion, HasTranslatedFields;

    protected $fillable = ['question', 'answer', 'sort', 'published'];

    protected $casts = [
        'question' => 'array',
        'answer' => 'array',
        'sort' => 'integer',
        'published' => 'boolean',
    ];
}
