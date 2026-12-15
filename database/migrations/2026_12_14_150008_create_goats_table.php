<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Goat subtype of `animals` (1:1, shared primary key). Holds goat-only attributes.
     */
    public function up(): void
    {
        Schema::create('goats', function (Blueprint $table) {
            $table->foreignId('animal_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('ear_type', 20)->nullable();
            $table->boolean('is_lactating')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goats');
    }
};
