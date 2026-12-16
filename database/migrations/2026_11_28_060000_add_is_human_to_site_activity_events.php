<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Separates real visitors from bots in admin traffic.
 * New page views count as real once the browser shows a person is there (a tap, scroll, key or mouse
 * move sends one ping), or when a member is signed in. Bots that only download pages never do.
 * Earlier page views are judged once here: a session counts as real when it was signed in, came from
 * another website, or opened two or more different pages; single anonymous hits with no referrer count as bots.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('site_activity_events') || Schema::hasColumn('site_activity_events', 'is_human')) {
            return;
        }
        Schema::table('site_activity_events', function (Blueprint $table) {
            $table->boolean('is_human')->nullable()->after('status_code');
            $table->index(['is_human', 'created_at']);
        });
        // created_at was created with MySQL's ON UPDATE CURRENT_TIMESTAMP; without this every update
        // below would reset the visit time to now.
        // Both raw statements here are MySQL-only; the SQLite test database starts empty and needs neither.
        $mysql = DB::getDriverName() === 'mysql';
        if ($mysql) {
            DB::statement('ALTER TABLE site_activity_events MODIFY created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
        DB::table('site_activity_events')->update(['is_human' => false]);
        if (!$mysql) {
            return;
        }
        DB::statement("UPDATE site_activity_events e JOIN (
            SELECT visitor_hash FROM site_activity_events GROUP BY visitor_hash
            HAVING MAX(user_id) IS NOT NULL OR COUNT(DISTINCT route_name) >= 2
                OR MAX(CASE WHEN referrer_host IS NOT NULL AND referrer_host NOT LIKE '%swiftkudi.com' THEN 1 ELSE 0 END) = 1
        ) h ON h.visitor_hash = e.visitor_hash SET e.is_human = 1");
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_activity_events', 'is_human')) {
            Schema::table('site_activity_events', function (Blueprint $table) {
                $table->dropIndex(['is_human', 'created_at']);
                $table->dropColumn('is_human');
            });
        }
    }
};
