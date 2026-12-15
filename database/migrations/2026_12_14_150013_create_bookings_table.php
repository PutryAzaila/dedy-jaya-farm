<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bookings (down payments). Buyer details are referenced via buyer_id (3NF).
     *
     * No status and no "converted" column: a booking is converted when a sales row
     * references it (sales.booking_id, unique), cancelled when cancelled_at is set, and
     * active otherwise. Storing a conversion timestamp would duplicate sales.sold_at, and
     * a sale correction (which deletes the sales row) automatically re-activates it.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('down_payment');
            $table->timestamp('booked_at');
            $table->date('expires_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['animal_id', 'cancelled_at']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
