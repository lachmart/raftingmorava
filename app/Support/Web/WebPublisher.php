<?php

namespace App\Support\Web;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

// "Publikovat web": tells the website to rebuild itself, and reads which version it actually serves.
final class WebPublisher
{
    /** @throws RuntimeException with a Czech message when the website didn't accept the request */
    public static function publish(): void
    {
        $settings = SiteSetting::current();
        if (blank($settings->webhook_url)) {
            throw new RuntimeException('V Nastavení webu chybí adresa webhooku.');
        }

        $version = $settings->content_version;
        $payload = parse_url($settings->webhook_url, PHP_URL_HOST) === 'api.github.com'
            ? ['event_type' => 'publish', 'client_payload' => ['version' => $version]]
            : ['event' => 'publish', 'version' => $version, 'published_at' => WebData::time(now())];
        $body = json_encode($payload);

        $request = Http::timeout(10)->withBody($body, 'application/json')->acceptJson();
        if (filled($settings->webhook_secret)) {
            $request->withHeaders(['X-Signature' => 'sha256='.hash_hmac('sha256', $body, $settings->webhook_secret)]);
        }
        if (filled($settings->webhook_token)) {
            $request->withToken($settings->webhook_token);
        }

        try {
            $response = $request->post($settings->webhook_url);
        } catch (Throwable) {
            throw new RuntimeException('Web neodpověděl. Zkus to za chvíli znovu.');
        }
        if (! $response->successful()) {
            throw new RuntimeException('Web požadavek odmítl (kód '.$response->status().').');
        }

        $settings->forceFill(['published_version' => $version, 'published_at' => now()])->save();
    }

    /** Version the website serves right now, from its /version.json; null when it can't be read. */
    public static function liveVersion(): ?int
    {
        $url = WebPath::url('/version.json');
        if (! $url) {
            return null;
        }

        try {
            $version = Http::timeout(5)->get($url, ['t' => now()->timestamp])->json('version');
        } catch (Throwable) {
            return null;
        }

        return is_numeric($version) ? (int) $version : null;
    }
}
