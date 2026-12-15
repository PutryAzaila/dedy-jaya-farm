<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sale_corrections', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_id')->nullable()->after('id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_corrections', function (Blueprint $table) {
            $table->dropIndex(['sale_id']);
            $table->dropColumn('sale_id');
        });
    }
};
