<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit trail of cancelled/corrected sales. Each row is an immutable snapshot of the
     * deleted sale (historical facts at that moment), plus the reason and the status the
     * animal was restored to.
     */
    public function up(): void
    {
        Schema::create('sale_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('sale_amount');
            $table->timestamp('sold_at');
            $table->text('sale_note')->nullable();
            $table->text('reason');
            $table->string('previous_status', 20);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('corrected_at');
            $table->timestamps();

            $table->index(['animal_id', 'corrected_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_corrections');
    }
};
