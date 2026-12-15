<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Archive history (mati / dipotong / lainnya). Separate table instead of archive columns
     * on animals because an animal can be archived and restored repeatedly; the open row
     * (restored_at null) is the current archive. previous_status is restored on unarchive.
     */
    public function up(): void
    {
        Schema::create('animal_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20);
            $table->text('note')->nullable();
            $table->string('previous_status', 20);
            $table->timestamp('archived_at');
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('restored_at')->nullable();
            $table->foreignId('restored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['animal_id', 'restored_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('animal_archives');
    }
};
