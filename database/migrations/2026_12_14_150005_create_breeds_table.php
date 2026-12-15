<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Breed lookup table per species, replacing the old free-text `breed` column (which
     * repeated breed names with spelling variants). `aliases` holds search spellings
     * (e.g. PE, etawa) and is only ever read as a whole list, so JSON keeps 1NF practical.
     */
    public function up(): void
    {
        Schema::create('breeds', function (Blueprint $table) {
            $table->id();
            $table->string('species', 10);
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->json('aliases')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['species', 'slug']);
            $table->unique(['species', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('breeds');
    }
};
