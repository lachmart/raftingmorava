<?php

namespace App\Support\Web;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\News;
use App\Models\ProgramDeparture;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Models\WebPage;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Public shape of every website entity in one language. Fields are always listed explicitly, so
// internal data (rewards, notes, clients) can never leak through toArray().
final class WebData
{
    public function __construct(private readonly string $lang) {}

    public function site(SiteSetting $settings): array
    {
        return [
            'phones' => collect($settings->phones)->map(fn ($p) => ['label' => $p['label'] ?? null, 'number' => $p['number'] ?? null])->values()->all(),
            'email' => $settings->email,
            'address' => $settings->address,
            'company_id' => $settings->company_id,
            'socials' => (object) array_filter($settings->socials ?? []),
        ];
    }

    public function categoryLink(?Category $category): ?array
    {
        return $category ? ['name' => $category->translated('name', $this->lang), 'slug' => $category->translated('slug', $this->lang)] : null;
    }

    public function category(Category $category): array
    {
        return [
            ...$this->categoryLink($category),
            'intro' => $this->html($category, 'intro'),
            'cover' => $this->image($category->cover),
            'seo' => $this->seo($category, 'name', 'intro'),
            'alternates' => $this->alternates($category),
        ];
    }

    public function programCard(TripProgram $program): array
    {
        return [
            'id' => $program->id,
            'slug' => $program->translated('slug', $this->lang),
            'title' => $program->translated('title', $this->lang),
            'perex' => $program->translated('perex', $this->lang),
            'cover' => $this->image($program->cover),
            'price' => self::price($program->price_per_person),
            'price_unit' => $program->price_unit,
            'duration_label' => $program->translated('duration_label', $this->lang) ?: $this->duration($program),
            'duration_minutes' => $program->duration_minutes,
            'number_of_days' => $program->number_of_days,
            'difficulty' => $program->difficulty,
            'vessels' => $program->vessels->sortBy('sort')->map(fn ($v) => $this->filterItem($v))->values()->all(),
            'region' => $program->region ? $this->filterItem($program->region) : null,
            'category' => $this->categoryLink($program->webCategory),
        ];
    }

    public function program(TripProgram $program): array
    {
        return [
            ...$this->programCard($program),
            'description' => $this->html($program, 'description_web'),
            'included' => $this->html($program, 'included'),
            'bring' => $this->html($program, 'bring'),
            'camp' => $program->translated('camp', $this->lang),
            'departure_place' => $program->translated('departure_place', $this->lang),
            'price_note' => $program->translated('price_note', $this->lang),
            'itinerary' => collect($program->itinerary)->map(fn (array $item) => [
                'day' => filled($item['day'] ?? null) ? (int) $item['day'] : null,
                'time' => $item['time'] ?? null,
                'text' => ($item['text'][$this->lang] ?? null) ?: ($item['text']['cs'] ?? null),
            ])->values()->all(),
            'group_min' => $program->group_min,
            'group_max' => $program->group_max,
            'min_age' => $program->min_age,
            'gallery' => collect($program->gallery)->map(fn ($image) => $this->image($image))->filter()->values()->all(),
            'days' => $program->programDays->map(fn ($day) => [
                'order' => $day->order,
                'start_location' => $this->place($day->location),
                'end_location' => $this->place($day->endLocation),
            ])->values()->all(),
            'schedule_mode' => $program->schedule_mode,
            'departures' => $program->visibleDepartures()->map(fn ($d) => $this->departure($d))->values()->all(),
            'seo' => $this->seo($program, 'title', 'perex'),
            'alternates' => $this->alternates($program),
        ];
    }

    public function departure(ProgramDeparture $departure): array
    {
        return [
            'id' => $departure->id,
            'start_date' => $departure->start_date->toDateString(),
            'end_date' => $departure->end_date->toDateString(),
            'status' => $departure->status,
            'provisional' => $departure->provisional,
            'bookable' => $departure->isBookable(),
        ];
    }

    /** Vessel / region – a filter value. */
    public function filterItem(Model $item): array
    {
        return ['name' => $item->translated('name', $this->lang), 'slug' => $item->slug];
    }

    public function location(Location $location): array
    {
        return [
            'id' => $location->id,
            ...$this->place($location),
            'description' => $location->translated('description', $this->lang),
        ];
    }

    public function equipment(Equipment $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->translated('public_name', $this->lang) ?: $item->name,
            'description' => $item->translated('description', $this->lang),
            'price_per_day' => self::price($item->price_per_day),
            'cover' => $this->image($item->cover),
        ];
    }

    public function newsCard(News $news): array
    {
        return [
            'slug' => $news->translated('slug', $this->lang),
            'title' => $news->translated('title', $this->lang),
            'perex' => $news->translated('perex', $this->lang),
            'cover' => $this->image($news->cover),
            'published_at' => self::time($news->published_at),
        ];
    }

    public function news(News $news): array
    {
        return [
            ...$this->newsCard($news),
            'body' => $this->html($news, 'body'),
            'seo' => $this->seo($news, 'title', 'perex'),
            'alternates' => $this->alternates($news),
        ];
    }

    public function page(WebPage $page): array
    {
        return [
            'slug' => $page->translated('slug', $this->lang),
            'title' => $page->translated('title', $this->lang),
            'body' => $this->html($page, 'body'),
            'seo' => $this->seo($page, 'title', 'body'),
            'alternates' => $this->alternates($page),
            'updated_at' => self::time($page->updated_at),
        ];
    }

    public function image(?array $image): ?array
    {
        if (blank($image['path'] ?? null)) {
            return null;
        }

        return [
            'url' => Storage::disk('uploads')->url($image['path']),
            'width' => $image['width'] ?? null,
            'height' => $image['height'] ?? null,
            'alt' => ($image['alt'][$this->lang] ?? null) ?: ($image['alt']['cs'] ?? null),
        ];
    }

    public function html(Model $record, string $field): ?string
    {
        $html = $record->translated($field, $this->lang);

        return filled($html) ? (string) str($html)->sanitizeHtml() : null;
    }

    /** @return array{cs: ?string, en: ?string} slugs of both language versions */
    public function alternates(Model $record): array
    {
        return ['cs' => $record->translated('slug', 'cs'), 'en' => $record->translated('slug', 'en')];
    }

    private function seo(Model $record, string $titleField, string $textField): array
    {
        $text = trim(html_entity_decode(strip_tags((string) $record->translated($textField, $this->lang))));

        return [
            'title' => $record->translated('seo_title', $this->lang) ?: $record->translated($titleField, $this->lang),
            'description' => $record->translated('seo_description', $this->lang) ?: (Str::limit($text, 160) ?: null),
        ];
    }

    private function place(?Location $location): ?array
    {
        return $location ? [
            'name' => $location->name,
            'map_url' => $location->map_url,
            'lat' => $location->lat === null ? null : (float) $location->lat,
            'lng' => $location->lng === null ? null : (float) $location->lng,
        ] : null;
    }

    /** "3 dny", "2,5 hodiny" / "3 days", "2.5 hours". */
    private function duration(TripProgram $program): ?string
    {
        if ($program->number_of_days > 1 || ! $program->duration_minutes) {
            return $this->plural((float) max(1, $program->number_of_days ?? 1), ['den', 'dny', 'dne', 'dní'], ['day', 'days']);
        }

        return $this->plural(round($program->duration_minutes / 60, 1), ['hodina', 'hodiny', 'hodiny', 'hodin'], ['hour', 'hours']);
    }

    /** $cs = [1, 2–4, decimal, 5+], $en = [1, other] */
    private function plural(float $n, array $cs, array $en): string
    {
        if ($this->lang === 'en') {
            return $n.' '.($n === 1.0 ? $en[0] : $en[1]);
        }

        $word = match (true) {
            floor($n) !== $n => $cs[2],
            $n === 1.0 => $cs[0],
            $n >= 2 && $n <= 4 => $cs[1],
            default => $cs[3],
        };

        return str_replace('.', ',', (string) $n).' '.$word;
    }

    /** ISO 8601 in Prague time (stored in UTC). */
    public static function time(?CarbonInterface $time): ?string
    {
        return $time?->copy()->setTimezone('Europe/Prague')->toIso8601String();
    }

    private static function price(mixed $price): ?int
    {
        return $price === null ? null : (int) round((float) $price);
    }
}
