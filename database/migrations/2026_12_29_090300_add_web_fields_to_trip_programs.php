<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Website fields of a program (= its trip page). Internal price-list fields stay untouched;
// the public text is description_web because `description` is the internal note.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_programs', function (Blueprint $table) {
            $table->boolean('published')->default(false)->after('active');
            $table->foreignId('region_id')->nullable()->after('web_category_id')->constrained('regions')->nullOnDelete();
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->json('perex')->nullable();
            $table->json('description_web')->nullable();
            $table->json('price_note')->nullable();
            $table->json('duration_label')->nullable();
            $table->json('included')->nullable();
            $table->json('bring')->nullable();
            $table->json('camp')->nullable();
            $table->json('departure_place')->nullable();
            $table->string('price_unit', 10)->default('person');
            $table->string('schedule_mode', 10)->default('on_request');
            $table->json('itinerary')->nullable();
            $table->unsignedSmallInteger('group_min')->nullable();
            $table->unsignedSmallInteger('group_max')->nullable();
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->string('difficulty', 10)->nullable();
            $table->json('cover')->nullable();
            $table->json('gallery')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->unsignedSmallInteger('web_order')->default(0);
        });

        Schema::create('program_vessel', function (Blueprint $table) {
            $table->foreignId('trip_program_id')->constrained('trip_programs')->cascadeOnDelete();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->primary(['trip_program_id', 'vessel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_vessel');

        Schema::table('trip_programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('region_id');
            $table->dropColumn([
                'published', 'title', 'slug', 'perex', 'description_web', 'price_note', 'duration_label',
                'included', 'bring', 'camp', 'departure_place', 'price_unit', 'schedule_mode', 'itinerary', 'group_min', 'group_max', 'min_age', 'difficulty', 'cover', 'gallery',
                'seo_title', 'seo_description', 'web_order',
            ]);
        });
    }
};
