<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Website settings – a single row (see SiteSetting::current()).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->json('phones')->nullable();
            $table->string('email')->nullable();
            $table->string('inquiry_notify_email')->nullable();
            $table->text('address')->nullable();
            $table->string('company_id')->nullable();
            $table->json('socials')->nullable();
            $table->string('web_url')->nullable();
            $table->json('allowed_origins')->nullable(); // extra origins for CORS (e.g. a preview site)
            $table->string('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->text('webhook_token')->nullable();
            $table->unsignedInteger('content_version')->default(0);
            $table->unsignedInteger('published_version')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
