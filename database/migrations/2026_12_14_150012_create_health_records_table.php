<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Health history and scheduled tasks in one table: a scheduled task becomes a history
     * entry when performed, so splitting would duplicate the row. Task status
     * (planned/due/overdue/done/skipped) is derived from the dates, never stored.
     * `cost` is private (never exposed publicly); `is_public` controls public visibility.
     */
    public function up(): void
    {
        Schema::create('health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->date('scheduled_for')->nullable();
            $table->date('performed_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->string('skip_reason', 255)->nullable();
            $table->string('product_or_dose', 150)->nullable();
            $table->string('vet_name', 100)->nullable();
            $table->unsignedBigInteger('cost')->nullable();
            $table->boolean('is_public')->default(true);
            $table->string('youtube_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['animal_id', 'scheduled_for']);
            $table->index(['performed_at', 'skipped_at', 'scheduled_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_records');
    }
};
