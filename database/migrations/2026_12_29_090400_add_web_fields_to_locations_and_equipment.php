<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Website fields: boarding points for the map, equipment for the rental price list.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->boolean('public')->default(false)->after('active');
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->json('description')->nullable();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->boolean('public')->default(false)->after('active');
            $table->json('public_name')->nullable();
            $table->json('description')->nullable();
            $table->json('cover')->nullable();
            $table->unsignedSmallInteger('web_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn(['public', 'lat', 'lng', 'description']));
        Schema::table('equipment', fn (Blueprint $table) => $table->dropColumn(['public', 'public_name', 'description', 'cover', 'web_order']));
    }
};
