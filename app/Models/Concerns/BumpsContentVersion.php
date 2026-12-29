<?php

namespace App\Models\Concerns;

use App\Models\SiteSetting;

// Any change of website content bumps site_settings.content_version
// (API cache key and the "unpublished changes" indicator in stage 2).
trait BumpsContentVersion
{
    protected static function bootBumpsContentVersion(): void
    {
        static::saved(fn () => SiteSetting::bumpContentVersion());
        static::deleted(fn () => SiteSetting::bumpContentVersion());
    }
}
