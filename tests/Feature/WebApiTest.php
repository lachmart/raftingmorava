<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\News;
use App\Models\Region;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\TripProgram;
use App\Models\Vessel;
use App\Models\WebPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WebApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function program(array $data = []): TripProgram
    {
        return TripProgram::create($data + [
            'name' => 'Interní název '.uniqid(), 'published' => true,
            'title' => ['cs' => 'Salza', 'en' => 'Salza river'], 'slug' => ['cs' => 'salza', 'en' => 'salza-river'],
            'price_per_person' => 4699, 'instructor_reward' => 1234, 'number_of_days' => 3,
            'description' => 'INTERNÍ POZNÁMKA',
        ]);
    }

    public function test_program_detail_lists_exactly_the_agreed_fields(): void
    {
        $program = $this->program([
            'region_id' => Region::create(['name' => ['cs' => 'Rakousko · Salza'], 'slug' => 'salza'])->id,
            'web_category_id' => Category::where('sort', 1)->value('id'),
            'description_web' => ['cs' => '<p>Popis</p><script>alert(1)</script>'],
            'itinerary' => [['day' => '1', 'time' => '17:00', 'text' => ['cs' => 'Odjezd', 'en' => 'Departure']]],
        ]);
        $program->vessels()->attach(Vessel::where('slug', 'kanoe')->value('id'));
        $program->programDays()->create(['order' => 1, 'location_id' => Location::create(['name' => 'Palfau', 'email_note' => 'INTERNÍ POZNÁMKA'])->id]);

        $response = $this->getJson('/api/v1/programs/salza')->assertOk()
            ->assertJsonPath('data.price', 4699)
            ->assertJsonPath('data.price_unit', 'person')
            ->assertJsonPath('data.duration_label', '3 dny')
            ->assertJsonPath('data.vessels.0.slug', 'kanoe')
            ->assertJsonPath('data.region.name', 'Rakousko · Salza')
            ->assertJsonPath('data.category.slug', 'zahranicni-vylety')
            ->assertJsonPath('data.days.0.start_location.name', 'Palfau')
            ->assertJsonPath('data.itinerary.0', ['day' => 1, 'time' => '17:00', 'text' => 'Odjezd'])
            ->assertJsonPath('data.alternates', ['cs' => 'salza', 'en' => 'salza-river'])
            ->assertJsonPath('data.description', '<p>Popis</p>')
            ->assertJsonPath('meta.lang', 'cs');

        $this->assertSame([
            'id', 'slug', 'title', 'perex', 'cover', 'price', 'price_unit', 'duration_label', 'duration_minutes', 'number_of_days',
            'difficulty', 'vessels', 'region', 'category', 'description', 'included', 'bring', 'camp', 'departure_place', 'price_note',
            'itinerary', 'group_min', 'group_max', 'min_age', 'gallery', 'days', 'schedule_mode', 'departures', 'seo', 'alternates',
        ], array_keys($response->json('data')));
        foreach (['INTERNÍ POZNÁMKA', 'Interní název', '1234'] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_unpublished_content_is_404(): void
    {
        $this->program(['published' => false]);
        WebPage::create(['title' => ['cs' => 'X'], 'slug' => ['cs' => 'x'], 'published' => false]);
        News::create(['title' => ['cs' => 'N'], 'slug' => ['cs' => 'n'], 'published_at' => now()->addDay()]);

        foreach (['programs/salza', 'pages/x', 'news/n', 'categories/nic'] as $url) {
            $this->getJson("/api/v1/{$url}")->assertNotFound()->assertJsonStructure(['message']);
        }
        $this->getJson('/api/v1/programs')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/sitemap')->assertJsonMissing(['type' => 'program']);
    }

    public function test_english_with_fallback_to_czech(): void
    {
        $this->program(['perex' => ['cs' => 'Česky']]);

        $this->getJson('/api/v1/programs/salza-river?lang=en')->assertOk()
            ->assertJsonPath('data.title', 'Salza river')
            ->assertJsonPath('data.perex', 'Česky')
            ->assertJsonPath('data.duration_label', '3 days');
        $this->getJson('/api/v1/programs/salza?lang=en')->assertOk()->assertJsonPath('data.slug', 'salza-river');
        $this->getJson('/api/v1/programs/salza?lang=xx')->assertJsonPath('meta.lang', 'cs');
    }

    public function test_duration_labels(): void
    {
        foreach ([60 => '1 hodina', 150 => '2,5 hodiny', 180 => '3 hodiny', 300 => '5 hodin'] as $minutes => $label) {
            $slug = 'd-'.$minutes;
            $this->program(['number_of_days' => 1, 'duration_minutes' => $minutes, 'slug' => ['cs' => $slug]]);
            $this->getJson("/api/v1/programs/{$slug}")->assertJsonPath('data.duration_label', $label);
        }
    }

    public function test_program_filters(): void
    {
        $a = $this->program(['difficulty' => 'easy', 'web_category_id' => Category::where('sort', 2)->value('id')]);
        $a->vessels()->attach(Vessel::where('slug', 'raft')->value('id'));
        $b = $this->program(['difficulty' => 'hard', 'slug' => ['cs' => 'b']]);

        foreach (['category=ceske-vylety' => $a, 'category=czech-trips&lang=en' => $a, 'vessel=raft' => $a, 'difficulty=hard' => $b] as $query => $expected) {
            $this->getJson("/api/v1/programs?{$query}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $expected->id);
        }
        $this->getJson('/api/v1/categories/ceske-vylety')->assertJsonCount(1, 'data.programs');
        $this->getJson('/api/v1/filters')->assertJsonPath('data.vessels.0', ['name' => 'Raft', 'slug' => 'raft', 'count' => 1])
            ->assertJsonPath('data.difficulties.2', ['value' => 'hard', 'name' => 'Těžká', 'count' => 1]);
    }

    public function test_remaining_endpoints_return_only_public_data(): void
    {
        Equipment::create(['name' => 'Raft R6 interní', 'note' => 'TAJNÉ', 'price_per_day' => 1000, 'public' => true, 'public_name' => ['cs' => 'Raftový komplet']]);
        Equipment::create(['name' => 'Skryté']);
        Location::create(['name' => 'Chomoutov', 'public' => true, 'lat' => 49.6386, 'lng' => 17.2471]);
        Location::create(['name' => 'Skryté']);
        TeamMember::create(['name' => 'Radim', 'published' => true]);
        News::create(['title' => ['cs' => 'A'], 'slug' => ['cs' => 'a'], 'published_at' => now()->subDay(), 'old_url' => '/stare/']);

        $this->getJson('/api/v1/rental')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Raftový komplet')
            ->assertJsonPath('data.0.price_per_day', 1000)->assertDontSee('TAJN');
        $this->getJson('/api/v1/locations')->assertJsonCount(1, 'data')->assertJsonPath('data.0.lat', 49.6386);
        $this->getJson('/api/v1/team')->assertJsonPath('data.0.phone', null);
        $this->getJson('/api/v1/news')->assertJsonPath('meta.total', 1)->assertJsonPath('links.next', null);
        $this->getJson('/api/v1/redirects')->assertJsonPath('data.0', ['from' => '/stare/', 'to' => '/aktuality/a/']);
        foreach (['categories', 'faq', 'testimonials', 'sitemap'] as $url) {
            $this->getJson("/api/v1/{$url}")->assertOk();
        }
    }

    public function test_site_never_exposes_webhook_or_internal_email(): void
    {
        SiteSetting::current()->update(['email' => 'info@example.com', 'inquiry_notify_email' => 'tajny@example.com', 'webhook_secret' => 'tajne', 'webhook_url' => 'https://hook.example.com']);

        $response = $this->getJson('/api/v1/site')->assertOk()->assertJsonPath('data.email', 'info@example.com');
        $this->assertSame(['phones', 'email', 'address', 'company_id', 'socials', 'partners', 'categories', 'languages'], array_keys($response->json('data')));
    }

    public function test_etag_and_version_change_with_content(): void
    {
        $program = $this->program();
        $first = $this->getJson('/api/v1/programs')->assertOk();
        $etag = $first->headers->get('ETag');
        $this->getJson('/api/v1/programs', ['If-None-Match' => $etag])->assertStatus(304);

        $program->update(['title' => ['cs' => 'Nový název']]);
        $second = $this->getJson('/api/v1/programs', ['If-None-Match' => $etag])->assertOk();
        $this->assertGreaterThan($first->json('meta.version'), $second->json('meta.version'));
    }

    public function test_cors_allows_the_website_and_listed_origins_only(): void
    {
        SiteSetting::current()->update(['web_url' => 'https://www.raftingmorava.cz/', 'allowed_origins' => ['https://nahled.example.com']]);

        foreach (['https://www.raftingmorava.cz', 'https://raftingmorava.cz', 'https://nahled.example.com'] as $origin) {
            $this->getJson('/api/v1/site', ['Origin' => $origin])->assertHeader('Access-Control-Allow-Origin', $origin);
        }
        $this->getJson('/api/v1/site', ['Origin' => 'https://evil.example.com'])->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->call('OPTIONS', '/api/v1/inquiries', server: ['HTTP_ORIGIN' => 'https://raftingmorava.cz', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST', 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type'])
            ->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://raftingmorava.cz');
    }
}
