<?php

use Database\Seeders\RbacSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Data migration: moves an existing permission catalogue from the old "feature.action"
     * slugs to the granular "area:feature:action" keys. RbacSeeder translates every role's
     * old grants before deleting the obsolete rows. Fresh databases (empty catalogue) are
     * left alone: they get the new keys when they are seeded.
     */
    public function up(): void
    {
        if (DB::table('permissions')->exists()) {
            (new RbacSeeder)->run();
        }
    }

    /**
     * The old slugs are not restored: they no longer exist in App\Enums\PermissionKey.
     */
    public function down(): void
    {
        //
    }
};
