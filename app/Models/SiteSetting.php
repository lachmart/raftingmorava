<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Website settings – exactly one row, always accessed through current().
class SiteSetting extends Model
{
    protected $fillable = [
        'phones', 'email', 'inquiry_notify_email', 'address', 'company_id', 'socials',
        'web_url', 'allowed_origins', 'webhook_url', 'webhook_secret', 'webhook_token',
    ];

    protected $casts = [
        'phones' => 'array',
        'socials' => 'array',
        'allowed_origins' => 'array',
        'webhook_secret' => 'encrypted',
        'webhook_token' => 'encrypted',
        'content_version' => 'integer',
        'published_version' => 'integer',
        'published_at' => 'datetime',
    ];

    /** Something changed since the last accepted publish. */
    public function hasUnpublishedChanges(): bool
    {
        return $this->content_version > $this->published_version;
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::create([])->refresh();
    }

    public static function bumpContentVersion(): void
    {
        static::current()->increment('content_version');
    }
}
