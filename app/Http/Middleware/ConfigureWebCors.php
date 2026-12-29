<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Limits browser access to /api/v1 to the website from "Nastavení webu". Runs before Laravel's
// HandleCors, which reads config('cors') on every request. No website URL yet = any origin.
class ConfigureWebCors
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/v1/*')) {
            $settings = SiteSetting::current();
            $origins = collect([$settings->web_url, ...($settings->allowed_origins ?? [])])
                ->filter()->map(fn (string $url) => self::origin($url))->filter()
                // Both raftingmorava.cz and www.raftingmorava.cz.
                ->flatMap(fn (string $o) => [$o, str_contains($o, '://www.') ? str_replace('://www.', '://', $o) : str_replace('://', '://www.', $o)])
                ->unique()->values()->all();

            config([
                'cors.allowed_origins' => $origins ?: ['*'],
                'cors.allowed_methods' => ['GET', 'POST'],
            ]);
        }

        return $next($request);
    }

    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);

        return isset($parts['scheme'], $parts['host'])
            ? $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
            : null;
    }
}
