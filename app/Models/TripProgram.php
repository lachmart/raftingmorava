<?php

namespace App\Models;

use App\Models\Concerns\BumpsContentVersion;
use App\Models\Concerns\HasTranslatedFields;
use App\Models\Concerns\HasWebImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Program catalog (price lists) and – via its web fields – a trip page on the website.
// `name` = the exact WP trip page title (exact-match inquiry pairing).
class TripProgram extends Model
{
    use BumpsContentVersion, HasTranslatedFields, HasWebImages;

    protected $fillable = [
        'name', 'web_category_id', 'price_per_person', 'instructor_reward', 'number_of_days', 'meeting_offset_minutes', 'duration_minutes', 'description', 'active',
        // website
        'published', 'region_id', 'title', 'slug', 'perex', 'description_web', 'price_note', 'price_unit', 'duration_label', 'included', 'bring', 'camp', 'departure_place', 'schedule_mode', 'itinerary', 'group_min', 'group_max', 'min_age', 'difficulty', 'cover', 'gallery', 'seo_title', 'seo_description', 'web_order',
    ];

    protected $casts = [
        'price_per_person' => 'decimal:2',
        'instructor_reward' => 'decimal:2',
        'number_of_days' => 'integer',
        'meeting_offset_minutes' => 'integer',
        'duration_minutes' => 'integer',
        'active' => 'boolean',
        'published' => 'boolean',
        'title' => 'array',
        'slug' => 'array',
        'perex' => 'array',
        'description_web' => 'array',
        'price_note' => 'array',
        'duration_label' => 'array',
        'included' => 'array',
        'bring' => 'array',
        'camp' => 'array',
        'departure_place' => 'array',
        'itinerary' => 'array',
        'cover' => 'array',
        'gallery' => 'array',
        'seo_title' => 'array',
        'seo_description' => 'array',
        'group_min' => 'integer',
        'group_max' => 'integer',
        'min_age' => 'integer',
        'web_order' => 'integer',
    ];

    // User-facing labels stay Czech; the DB values are English.
    public const DIFFICULTIES = [
        'easy' => 'Lehká',
        'medium' => 'Střední',
        'hard' => 'Těžká',
    ];

    public const PRICE_UNITS = [
        'person' => 'za osobu',
        'child' => 'za dítě',
        'group' => 'za skupinu',
    ];

    // How dates are offered on the website: free wish / listed departures only / both.
    public const SCHEDULE_MODES = [
        'on_request' => 'Po domluvě',
        'fixed' => 'Jen vypsané termíny',
        'both' => 'Vypsané termíny i jiný termín',
    ];

    // In-memory defaults mirror the DB ones, so a just-created program reads the same as a loaded one.
    protected $attributes = ['price_unit' => 'person', 'schedule_mode' => 'on_request'];

    public const DEFAULT_MEETING_OFFSET = 50;

    public const NEXT_DAY_START = '09:00';

    public const NEXT_DAY_END = '15:00';

    /**
     * Sraz and konec for a day starting at $start: sraz = start − the program's offset; konec =
     * start + the program's duration on day 1, start + the default 9–15 length on later days.
     *
     * @return array{meeting_time: ?string, end_time: ?string}
     */
    public static function meetingAndEndFor(?self $program, int $order, ?string $start): array
    {
        if (blank($start)) {
            return ['meeting_time' => null, 'end_time' => null];
        }

        $start = Carbon::createFromFormat('H:i', substr($start, 0, 5));
        $offset = $program?->meeting_offset_minutes ?? self::DEFAULT_MEETING_OFFSET;
        $length = $order === 1
            ? $program?->duration_minutes
            : Carbon::parse(self::NEXT_DAY_START)->diffInMinutes(Carbon::parse(self::NEXT_DAY_END));

        return [
            'meeting_time' => $start->copy()->subMinutes($offset)->format('H:i'),
            'end_time' => $length ? $start->copy()->addMinutes((int) $length)->format('H:i') : null,
        ];
    }

    /**
     * Default times of the trip's day $order: day 1 starts at the entered time, later days 9–15.
     *
     * @return array{meeting_time: ?string, start_time: ?string, end_time: ?string}
     */
    public static function dayTimes(?self $program, int $order, ?string $firstDayStart): array
    {
        $start = $order === 1
            ? (filled($firstDayStart) ? substr($firstDayStart, 0, 5) : null)
            : self::NEXT_DAY_START;

        $derived = self::meetingAndEndFor($program, $order, $start);

        return ['meeting_time' => $derived['meeting_time'], 'start_time' => $start, 'end_time' => $derived['end_time']];
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /** Day-by-day location template for multi-day routes (order → location). */
    public function programDays(): HasMany
    {
        return $this->hasMany(TripProgramDay::class)->orderBy('order');
    }

    protected static function webImageFields(): array
    {
        return ['cover' => 'single', 'gallery' => 'list'];
    }

    /** Main website category (also groups programs in the catalog). */
    public function webCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'web_category_id');
    }

    public function vessels(): BelongsToMany
    {
        return $this->belongsToMany(Vessel::class, 'program_vessel');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** Departures shown on the website; none when the program runs by agreement only. */
    public function visibleDepartures(): Collection
    {
        return $this->schedule_mode === 'on_request' ? collect() : $this->departures()->visible()->get();
    }

    /** Dates offered on the website. Independent of trips – a trip is created from an inquiry. */
    public function departures(): HasMany
    {
        return $this->hasMany(ProgramDeparture::class)->orderBy('start_date')->orderBy('id');
    }
}
