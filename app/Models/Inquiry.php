<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Inquiry from WordPress (CF7). Program pairing is exact-match on proposed_program_name.
class Inquiry extends Model
{
    protected $fillable = [
        'program_id', 'proposed_program_name', 'approximate_dates',
        'client_name', 'client_email', 'client_phone', 'people_count', 'note',
        'status', 'source', 'trip_id',
        // from the new website
        'lang', 'type', 'items', 'departure_id', 'consent_at',
    ];

    protected $casts = ['items' => 'array', 'consent_at' => 'datetime'];

    // In-memory defaults mirror the DB ones.
    protected $attributes = ['lang' => 'cs', 'type' => 'program'];

    public const TYPES = [
        'program' => 'Výlet',
        'rental' => 'Půjčovna',
    ];

    // User-facing labels stay Czech; the DB values are English.
    public const STATUSES = [
        'new' => 'Nová',
        'in_progress' => 'V jednání',
        'confirmed' => 'Potvrzená',
        'rejected' => 'Zamítnutá',
    ];

    public const SOURCES = [
        'web' => 'Web (formulář)',
        'manual' => 'Ruční zadání',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(TripProgram::class, 'program_id');
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(ProgramDeparture::class, 'departure_id');
    }

    /** Requested rental equipment, e.g. "2× Raft, 1× Kánoe"; null when there is none. */
    public function itemsLabel(): ?string
    {
        if (blank($this->items)) {
            return null;
        }

        $names = Equipment::whereKey(array_column($this->items, 'equipment_id'))->pluck('name', 'id');

        return collect($this->items)->map(fn (array $i) => $i['quantity'].'× '.($names[$i['equipment_id']] ?? 'smazané vybavení'))->implode(', ');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
