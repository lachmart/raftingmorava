<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Website categories replace the fixed trip_programs.category (school/domestic/foreign).
// The old column stays (unused, it has a default): the SQL is run by hand before the new code is
// uploaded, and the old code still reads it in between.
// Written set-based (no reads into PHP) so `migrate --pretend` yields complete SQL for production.
return new class extends Migration
{
    // sort => [old category key, cs name, en name, cs slug, en slug]
    private const CATEGORIES = [
        1 => ['foreign', 'Zahraniční výlety', 'Trips abroad', 'zahranicni-vylety', 'trips-abroad'],
        2 => ['domestic', 'Výlety v ČR', 'Trips in Czechia', 'ceske-vylety', 'czech-trips'],
        3 => ['school', 'Školní výlety', 'School trips', 'skolni-vylety', 'school-trips'],
        4 => [null, 'Firemní programy', 'Corporate programs', 'firemni-programy', 'corporate-programs'],
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('slug');
            $table->json('intro')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->json('cover')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        foreach (self::CATEGORIES as $sort => [, $cs, $en, $slugCs, $slugEn]) {
            DB::table('categories')->insert([
                'name' => json_encode(['cs' => $cs, 'en' => $en], JSON_UNESCAPED_UNICODE),
                'slug' => json_encode(['cs' => $slugCs, 'en' => $slugEn]),
                'sort' => $sort,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('trip_programs', function (Blueprint $table) {
            $table->foreignId('web_category_id')->nullable()->after('name')
                ->constrained('categories')->nullOnDelete();
        });

        foreach (self::CATEGORIES as $sort => [$key]) {
            if ($key) {
                DB::statement(
                    'UPDATE trip_programs SET web_category_id = (SELECT id FROM categories WHERE sort = ?) WHERE category = ?',
                    [$sort, $key],
                );
            }
        }
    }

    public function down(): void
    {
        Schema::table('trip_programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('web_category_id');
        });

        Schema::dropIfExists('categories');
    }
};
