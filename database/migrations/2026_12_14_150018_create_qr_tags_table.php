<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reusable physical QR tags (code like Q001, URL /q/{code}). The tag itself holds no
     * animal reference: the current holder is the open row in qr_tag_assignments
     * (released_at null), so the assignment is stored exactly once.
     */
    public function up(): void
    {
        Schema::create('qr_tags', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('label_note', 150)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_tags');
    }
};
