<?php

namespace Tests\Feature;

use App\Filament\Pages\WebSettings;
use App\Models\SiteSetting;
use App\Support\Web\WebPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WebPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->actingAs($this->userWithRole('Superadmin'));
        SiteSetting::current()->update(['web_url' => 'https://web.example.com', 'webhook_url' => 'https://hook.example.com/x', 'webhook_secret' => 'tajne']);
        SiteSetting::bumpContentVersion();
    }

    public function test_publish_sends_a_signed_request_and_remembers_the_version(): void
    {
        Http::fake(['hook.example.com/*' => Http::response('', 202)]);

        Livewire::test(WebSettings::class)->callAction('publishWeb')->assertNotified('Požadavek přijat');

        Http::assertSent(fn (Request $r) => $r['version'] === 1 && $r['event'] === 'publish'
            && $r->header('X-Signature')[0] === 'sha256='.hash_hmac('sha256', $r->body(), 'tajne'));
        $this->assertFalse(SiteSetting::current()->hasUnpublishedChanges());
    }

    public function test_refused_publish_is_reported_and_changes_nothing(): void
    {
        Http::fake(['hook.example.com/*' => Http::response('', 500)]);

        Livewire::test(WebSettings::class)->callAction('publishWeb')->assertNotified('Web se nepodařilo publikovat');

        $this->assertTrue(SiteSetting::current()->hasUnpublishedChanges());
    }

    public function test_check_distinguishes_accepted_from_finished(): void
    {
        Http::fake(['hook.example.com/*' => Http::response('', 202), 'web.example.com/version.json*' => Http::sequence()->push(['version' => 0])->push(['version' => 1])->push('<html>', 200)]);
        WebPublisher::publish();

        Livewire::test(WebSettings::class)->callAction('checkWeb')->assertNotified('Publikace ještě není hotová');
        Livewire::test(WebSettings::class)->callAction('checkWeb')->assertNotified('Web je aktuální');
        Livewire::test(WebSettings::class)->callAction('checkWeb')->assertNotified('Stav webu nejde zjistit');
    }
}
