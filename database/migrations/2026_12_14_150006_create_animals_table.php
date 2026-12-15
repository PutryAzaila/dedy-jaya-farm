<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supertype for every animal (cow or goat): attributes shared by all species.
     * Species-specific attributes live in the 1:1 subtype tables `cows` and `goats`
     * (PK = FK animal_id). `species` is the subtype discriminator.
     *
     * Normalization notes:
     * - No derived data: current weight (latest weight_records row), age (birth_date),
     *   qurban eligibility (age + species rule) and sold_at (sales.sold_at) are computed.
     * - `qurban_override` is a fact chosen by the farmer (null = automatic), not derived.
     * - `status` is the authoritative lifecycle state; bookings/sales/animal_archives hold history.
     * - Buyer data is never stored here (see buyers).
     */
    public function up(): void
    {
        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->string('species', 10);
            $table->string('tag_number', 80)->unique();
            $table->string('slug', 160)->unique();
            $table->string('name', 100)->nullable();
            $table->foreignId('breed_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('gender', 10);
            $table->date('birth_date')->nullable();
            $table->boolean('birth_date_is_estimate')->default(false);
            $table->date('arrived_at');
            $table->string('coat_color', 50)->nullable();
            $table->unsignedBigInteger('price_min')->nullable();
            $table->unsignedBigInteger('price_max')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('available');
            $table->boolean('is_published')->default(true);
            $table->boolean('qurban_override')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['species', 'status', 'arrived_at']);
            $table->index(['status', 'is_published']);

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $table->fullText(['name', 'description']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('animals');
    }
};
