<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Website filter catalogs: vessel type and region. The slug is the filter value in the API.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['vessels', 'regions'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->json('name');
                $table->string('slug')->unique();
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        $vessels = [
            ['Raft', 'Raft', 'raft'],
            ['Kánoe / Baraka', 'Canoe / Baraka', 'kanoe'],
            ['Kajak', 'Kayak', 'kajak'],
            ['Packraft', 'Packraft', 'packraft'],
            ['Paddleboard', 'Paddleboard', 'paddleboard'],
        ];
        foreach ($vessels as $i => [$cs, $en, $slug]) {
            DB::table('vessels')->insert([
                'name' => json_encode(['cs' => $cs, 'en' => $en], JSON_UNESCAPED_UNICODE),
                'slug' => $slug,
                'sort' => $i + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
        Schema::dropIfExists('vessels');
    }
};
