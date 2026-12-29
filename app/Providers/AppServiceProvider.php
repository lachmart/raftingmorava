<?php

namespace App\Providers;

use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Superadmin has access to everything – bypasses all Policy methods.
        Gate::before(function ($user, string $ability) {
            return $user->hasRole('Superadmin') ? true : null;
        });

        // Website API. The static build reads many pages in a row, hence the generous read limit.
        RateLimiter::for('web-content', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
        // Inquiries: strict per person, looser per address (a school or a proxy shares one IP).
        RateLimiter::for('web-inquiries', fn (Request $request) => [
            Limit::perMinute(30)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('mail:'.$request->ip().'|'.mb_strtolower($request->string('email')->toString())),
        ]);

        // Column manager changes (reorder, show/hide) apply immediately. Filament 5 defers them
        // behind an "apply" button at the bottom of the dropdown, which with many columns sits
        // below the screen – a dragged column then looked like it did nothing.
        Table::configureUsing(fn (Table $table) => $table->deferColumnManager(false));
    }
}
