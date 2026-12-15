<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cow subtype of `animals` (1:1, shared primary key). Holds cattle-only attributes.
     */
    public function up(): void
    {
        Schema::create('cows', function (Blueprint $table) {
            $table->foreignId('animal_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('body_condition_score')->nullable()->comment('BCS 1-5');
            $table->boolean('is_nose_roped')->default(false)->comment('Sudah dikeluh / tali hidung');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cows');
    }
};
