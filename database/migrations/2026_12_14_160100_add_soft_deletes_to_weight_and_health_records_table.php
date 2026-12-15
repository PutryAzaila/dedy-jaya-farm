<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records module: weight and health entries are soft deleted so a mistaken delete
     * can be undone from the "Urungkan" toast (POST …/restore). Trashed rows are
     * invisible everywhere through the SoftDeletes global scope.
     */
    public function up(): void
    {
        Schema::table('weight_records', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('health_records', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weight_records', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('health_records', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
