<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dates offered on the website for a program. Not trips: a trip is created only from an inquiry.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_program_id')->constrained('trip_programs')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20);
            $table->boolean('provisional')->default(false);
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->index(['trip_program_id', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_departures');
    }
};
