<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buyers referenced by bookings, booking requests, sales and sale corrections.
     * Extracted so name/address are stored once per buyer instead of repeated per
     * transaction (3NF). The normalized WhatsApp number (62xxxxxxxxxx) identifies a buyer.
     */
    public function up(): void
    {
        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('whatsapp', 20)->unique();
            $table->text('address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyers');
    }
};
