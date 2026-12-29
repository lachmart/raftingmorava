<?php

namespace Tests\Feature;

use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\WebPages\Pages\CreateWebPage;
use App\Models\News;
use App\Models\WebPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class WebNewsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_writes_news(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(CreateNews::class)
            ->fillForm([
                'title' => ['cs' => 'Sezóna začíná', 'en' => 'Season starts'],
                'slug' => ['cs' => 'sezona-zacina', 'en' => 'season-starts'],
                'perex' => ['cs' => 'Od května jezdíme.'],
                'published_at' => '2026-10-20 10:00:00',
                'old_url' => '/co-je-to-raft/',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $news = News::where('slug->cs', 'sezona-zacina')->firstOrFail();
        $this->assertSame('Season starts', $news->translated('title', 'en'));
        $this->assertSame('/co-je-to-raft/', $news->old_url);
    }

    public function test_published_scope_hides_drafts_and_future_news(): void
    {
        $live = News::create(['title' => ['cs' => 'A'], 'slug' => ['cs' => 'a'], 'published_at' => Carbon::now()->subDay()]);
        News::create(['title' => ['cs' => 'B'], 'slug' => ['cs' => 'b'], 'published_at' => null]);
        News::create(['title' => ['cs' => 'C'], 'slug' => ['cs' => 'c'], 'published_at' => Carbon::now()->addDay()]);

        $this->assertSame([$live->id], News::published()->pluck('id')->all());
    }

    public function test_superadmin_creates_a_page_with_unique_slug(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));
        WebPage::create(['title' => ['cs' => 'Kontakt'], 'slug' => ['cs' => 'kontakt'], 'published' => true]);

        Livewire::test(CreateWebPage::class)
            ->fillForm(['title' => ['cs' => 'Kontakt 2'], 'slug' => ['cs' => 'kontakt']])
            ->call('create')
            ->assertHasFormErrors(['slug.cs']);
    }

    public function test_only_superadmin_manages_news_and_pages(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        $this->assertFalse(Gate::allows('viewAny', News::class));
        $this->assertFalse(Gate::allows('viewAny', WebPage::class));
    }
}
