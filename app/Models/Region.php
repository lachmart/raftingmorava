<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Region on the website (Rakousko · Salza, Morava…) – a program filter.
class Region extends Model
{
    use BumpsContentVersion, HasTranslatedFields;

    protected $fillable = ['name', 'slug', 'sort'];

    protected $casts = ['name' => 'array', 'sort' => 'integer'];

    public function programs(): HasMany
    {
        return $this->hasMany(TripProgram::class);
    }

    /** Select options: id => Czech name, in display order. */
    public static function options(): array
    {
        return static::orderBy('sort')->get()->mapWithKeys(fn (self $v) => [$v->id => $v->translated('name')])->all();
    }
}
