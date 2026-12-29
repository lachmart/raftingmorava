<?php

namespace Tests\Feature;

use App\Filament\Pages\WebSettings;
use App\Models\Category;
use App\Models\News;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Models\WebPage;
use App\Support\Web\WebPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_saves_web_settings(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(WebSettings::class)
            ->fillForm([
                'email' => 'raftingmorava@seznam.cz',
                'inquiry_notify_email' => 'poptavky@raftingmorava.cz',
                'web_url' => 'https://raftingmorava.cz',
                'phones' => [['label' => 'Radim', 'number' => '777 123 456']],
                'socials' => ['facebook' => 'https://www.facebook.com/raftingmorava/'],
                'webhook_secret' => 'tajne',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::current();
        $this->assertSame('https://raftingmorava.cz', $settings->web_url);
        $this->assertSame('777 123 456', $settings->phones[0]['number']);
        $this->assertSame('tajne', $settings->webhook_secret);
    }

    public function test_only_superadmin_opens_web_settings(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->assertFalse(WebSettings::canAccess());

        $this->actingAs($this->userWithRole('Superadmin'));
        $this->assertTrue(WebSettings::canAccess());
    }

    public function test_web_paths_follow_the_current_site_structure(): void
    {
        $program = TripProgram::create(['name' => 'X', 'instructor_reward' => 0, 'slug' => ['cs' => 'nebe-a-voda', 'en' => 'sky-and-water']]);
        $news = News::create(['title' => ['cs' => 'A'], 'slug' => ['cs' => 'sezona']]);
        $page = WebPage::create(['title' => ['cs' => 'Kontakt'], 'slug' => ['cs' => 'kontakt']]);
        $category = Category::where('sort', 3)->first();

        $this->assertSame('/vylety/nebe-a-voda/', WebPath::for($program));
        $this->assertSame('/en/vylety/sky-and-water/', WebPath::for($program, 'en'));
        $this->assertSame('/en/aktuality/sezona/', WebPath::for($news, 'en')); // missing EN slug → CS slug
        $this->assertSame('/kontakt/', WebPath::for($page));
        $this->assertSame('/skolni-vylety/', WebPath::for($category));

        $this->assertNull(WebPath::url('/kontakt/'));
        SiteSetting::current()->update(['web_url' => 'https://raftingmorava.cz/']);
        $this->assertSame('https://raftingmorava.cz/kontakt/', WebPath::url('/kontakt/'));
    }
}
