<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use BumpsContentVersion, HasTranslatedFields;

    protected $fillable = ['name', 'email_note', 'map_url', 'active', 'public', 'lat', 'lng', 'description'];

    protected $casts = ['active' => 'boolean', 'public' => 'boolean', 'lat' => 'decimal:6', 'lng' => 'decimal:6', 'description' => 'array'];

    public function tripDays(): HasMany
    {
        return $this->hasMany(TripDay::class);
    }
}
