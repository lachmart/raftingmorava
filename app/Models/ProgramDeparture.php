<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

// A date offered on the website for a program. The status is always set by hand – nothing counts
// participants. Past departures leave the website on their own (Prague time) but stay in the system.
class ProgramDeparture extends Model
{
    use BumpsContentVersion;

    public const TIMEZONE = 'Europe/Prague';

    // User-facing labels stay Czech; the DB/API values are English.
    public const STATUSES = [
        'open' => 'Volno',
        'last_places' => 'Poslední místa',
        'full' => 'Obsazeno',
    ];

    protected $fillable = ['trip_program_id', 'start_date', 'end_date', 'status', 'provisional', 'published'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'provisional' => 'boolean',
        'published' => 'boolean',
    ];

    /** Today's date in Prague – the app itself runs in UTC. */
    public static function today(): string
    {
        return Carbon::now(self::TIMEZONE)->toDateString();
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(TripProgram::class, 'trip_program_id');
    }

    /** On the website: published and not over yet (visible through its last day). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('published', true)->whereDate('end_date', '>=', self::today());
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->whereDate('end_date', '<', self::today());
    }

    /** Can be picked in an inquiry: visible, not full, and starting tomorrow at the earliest. */
    public function isBookable(): bool
    {
        return $this->published
            && $this->status !== 'full'
            && $this->start_date->toDateString() > self::today();
    }

    /** "29. 7. – 31. 7. 2027" */
    public function label(): string
    {
        $end = $this->end_date->format('j. n. Y');

        return match (true) {
            $this->start_date->equalTo($this->end_date) => $end,
            $this->start_date->year === $this->end_date->year => $this->start_date->format('j. n.').' – '.$end,
            default => $this->start_date->format('j. n. Y').' – '.$end,
        };
    }
}
