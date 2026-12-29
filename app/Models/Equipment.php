<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Equipment extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    // Irregular plural – the table is named "equipment".
    protected $table = 'equipment';

    protected $fillable = ['name', 'price_per_day', 'note', 'active', 'public', 'public_name', 'description', 'cover', 'web_order'];

    protected $casts = ['price_per_day' => 'decimal:2', 'active' => 'boolean', 'public' => 'boolean', 'public_name' => 'array', 'description' => 'array', 'cover' => 'array', 'web_order' => 'integer'];

    protected static function webImageFields(): array
    {
        return ['cover' => 'single'];
    }

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'trip_equipment')
            ->withPivot(['quantity', 'price_per_unit'])
            ->withTimestamps();
    }
}
