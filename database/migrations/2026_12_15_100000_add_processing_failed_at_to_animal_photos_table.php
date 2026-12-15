<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Set by ProcessAnimalPhoto::failed() when every retry gave up; cleared once variants are saved.
     */
    public function up(): void
    {
        Schema::table('animal_photos', function (Blueprint $table) {
            $table->timestamp('processing_failed_at')->nullable()->after('variants');
        });
    }

    public function down(): void
    {
        Schema::table('animal_photos', function (Blueprint $table) {
            $table->dropColumn('processing_failed_at');
        });
    }
};
