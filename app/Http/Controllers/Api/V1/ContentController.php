<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\FaqItem;
use App\Models\Location;
use App\Models\News;
use App\Models\Partner;
use App\Models\Region;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TripProgram;
use App\Models\Vessel;
use App\Models\WebPage;
use App\Support\Web\WebData;
use App\Support\Web\WebPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Public read-only content for the website (/api/v1). Only published records; ?lang=cs|en.
class ContentController extends Controller
{
    private string $lang;

    private WebData $web;

    /** Called by the router for every request (the constructor may run once for several). */
    public function callAction(string $method, array $parameters): mixed
    {
        $this->lang = request()->query('lang') === 'en' ? 'en' : 'cs';
        $this->web = new WebData($this->lang);

        return $this->{$method}(...array_values($parameters));
    }

    public function site(): JsonResponse
    {
        return $this->respond([
            ...$this->web->site(SiteSetting::current()),
            'partners' => Partner::where('published', true)->orderBy('sort')->get()
                ->map(fn (Partner $p) => ['name' => $p->name, 'url' => $p->url, 'logo' => $this->web->image($p->logo)]),
            'categories' => Category::orderBy('sort')->get()->map(fn (Category $c) => $this->web->categoryLink($c)),
            'languages' => ['cs', 'en'],
        ]);
    }

    public function categories(): JsonResponse
    {
        return $this->respond(Category::orderBy('sort')->get()->map(fn (Category $c) => $this->web->category($c)));
    }

    public function category(string $slug): JsonResponse
    {
        $category = $this->bySlug(Category::query(), $slug);

        return $this->respond([
            ...$this->web->category($category),
            'programs' => $this->programQuery()->where('web_category_id', $category->id)->get()
                ->map(fn (TripProgram $p) => $this->web->programCard($p)),
        ]);
    }

    public function programs(Request $request): JsonResponse
    {
        $query = $this->programQuery();

        if (filled($category = $request->string('category')->toString())) {
            $query->whereHas('webCategory', fn ($q) => $q->where(fn ($q) => $q->where('slug->cs', $category)->orWhere('slug->en', $category)));
        }
        if (filled($vessel = $request->string('vessel')->toString())) {
            $query->whereRelation('vessels', 'slug', $vessel);
        }
        if (filled($region = $request->string('region')->toString())) {
            $query->whereRelation('region', 'slug', $region);
        }
        if (filled($difficulty = $request->string('difficulty')->toString())) {
            $query->where('difficulty', $difficulty);
        }

        return $this->respond($query->get()->map(fn (TripProgram $p) => $this->web->programCard($p)));
    }

    public function program(string $slug): JsonResponse
    {
        $program = $this->bySlug($this->programQuery()->with(['programDays.location', 'programDays.endLocation']), $slug);

        return $this->respond($this->web->program($program));
    }

    public function filters(): JsonResponse
    {
        $published = fn ($query) => $query->where('published', true);
        $item = fn (Model $m) => [...$this->web->filterItem($m), 'count' => $m->programs_count];
        $counts = TripProgram::where('published', true)->whereNotNull('difficulty')
            ->selectRaw('difficulty, count(*) as total')->groupBy('difficulty')->pluck('total', 'difficulty');
        $names = $this->lang === 'en' ? ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] : TripProgram::DIFFICULTIES;

        return $this->respond([
            'vessels' => Vessel::withCount(['programs' => $published])->orderBy('sort')->get()->map($item),
            'regions' => Region::withCount(['programs' => $published])->orderBy('sort')->get()->map($item),
            'difficulties' => collect($names)->map(fn ($name, $value) => ['value' => $value, 'name' => $name, 'count' => (int) ($counts[$value] ?? 0)])->values(),
        ]);
    }

    public function locations(): JsonResponse
    {
        return $this->respond(Location::where('public', true)->orderBy('name')->get()->map(fn (Location $l) => $this->web->location($l)));
    }

    public function rental(): JsonResponse
    {
        return $this->respond(Equipment::where('public', true)->orderBy('web_order')->orderBy('name')->get()->map(fn (Equipment $e) => $this->web->equipment($e)));
    }

    public function newsList(): JsonResponse
    {
        $page = News::published()->orderByDesc('published_at')->orderByDesc('id')->paginate(12)->withQueryString();

        return $this->respond($page->getCollection()->map(fn (News $n) => $this->web->newsCard($n)), [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ], [
            'first' => $page->url(1),
            'last' => $page->url($page->lastPage()),
            'prev' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
        ]);
    }

    public function news(string $slug): JsonResponse
    {
        return $this->respond($this->web->news($this->bySlug(News::published(), $slug)));
    }

    public function page(string $slug): JsonResponse
    {
        return $this->respond($this->web->page($this->bySlug(WebPage::where('published', true), $slug)));
    }

    public function faq(): JsonResponse
    {
        return $this->respond(FaqItem::where('published', true)->orderBy('sort')->get()->map(fn (FaqItem $f) => [
            'question' => $f->translated('question', $this->lang),
            'answer' => $this->web->html($f, 'answer'),
        ]));
    }

    public function team(): JsonResponse
    {
        return $this->respond(TeamMember::where('published', true)->orderBy('sort')->get()->map(fn (TeamMember $m) => [
            'name' => $m->name,
            'role' => $m->translated('role', $this->lang),
            'photo' => $this->web->image($m->photo),
            'phone' => $m->phone,
            'email' => $m->email,
        ]));
    }

    public function testimonials(): JsonResponse
    {
        return $this->respond(Testimonial::where('published', true)->orderBy('sort')->get()->map(fn (Testimonial $t) => [
            'author' => $t->author,
            'text' => $t->translated('text', $this->lang),
        ]));
    }

    /** All public URLs in both languages; ignores ?lang. */
    public function sitemap(): JsonResponse
    {
        $records = [
            'category' => Category::orderBy('sort')->get(),
            'program' => TripProgram::where('published', true)->orderBy('web_order')->get(),
            'news' => News::published()->orderByDesc('published_at')->get(),
            'page' => WebPage::where('published', true)->get(),
        ];

        return $this->respond(collect($records)->flatMap(fn ($items, $type) => $items->flatMap(
            fn (Model $record) => collect(['cs', 'en'])->map(fn (string $lang) => [
                'type' => $type,
                'lang' => $lang,
                'slug' => $record->translated('slug', $lang),
                'path' => WebPath::for($record, $lang),
                'updated_at' => WebData::time($record->updated_at),
                'alternates' => ['cs' => WebPath::for($record, 'cs'), 'en' => WebPath::for($record, 'en')],
            ]),
        ))->values());
    }

    public function redirects(): JsonResponse
    {
        return $this->respond(News::published()->whereNotNull('old_url')->get()
            ->map(fn (News $n) => ['from' => $n->old_url, 'to' => WebPath::for($n)]));
    }

    private function programQuery(): Builder
    {
        return TripProgram::query()->where('published', true)
            ->with(['vessels', 'region', 'webCategory'])
            ->orderBy('web_order')->orderBy('id');
    }

    /** Slug in the requested language first, then the Czech one (missing translation). */
    private function bySlug(Builder $query, string $slug): Model
    {
        return (clone $query)->where("slug->{$this->lang}", $slug)->first()
            ?? $query->where('slug->cs', $slug)->first()
            ?? abort(404, $this->lang === 'en' ? 'Not found.' : 'Nenalezeno.');
    }

    private function respond(mixed $data, array $meta = [], ?array $links = null): JsonResponse
    {
        return response()->json(array_filter([
            'data' => $data,
            'links' => $links,
            'meta' => ['lang' => $this->lang, 'version' => SiteSetting::current()->content_version, ...$meta],
        ], fn ($v) => $v !== null), options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
