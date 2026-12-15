<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Single source of truth for which tag hangs on which animal. Open row = released_at null.
     *
     * open_qr_tag_id / open_animal_id are VIRTUAL generated columns (equal to the key while
     * the row is open, NULL once released). Their unique indexes let the database enforce
     * "at most one open assignment per tag" and "at most one tag per animal" without
     * duplicating the current holder on qr_tags. Never written by the application.
     */
    public function up(): void
    {
        Schema::create('qr_tag_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('released_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unsignedBigInteger('open_qr_tag_id')->nullable()
                ->virtualAs('case when released_at is null then qr_tag_id end');
            $table->unsignedBigInteger('open_animal_id')->nullable()
                ->virtualAs('case when released_at is null then animal_id end');
            $table->unique('open_qr_tag_id');
            $table->unique('open_animal_id');
            $table->index(['qr_tag_id', 'released_at']);
            $table->index(['animal_id', 'released_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_tag_assignments');
    }
};
