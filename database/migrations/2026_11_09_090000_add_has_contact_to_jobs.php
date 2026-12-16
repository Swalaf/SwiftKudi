<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SwiftKudi only shows imported listings that publish a business contact. Reading that from the
 * JSON metadata of every row took seconds per page, so it becomes an indexed flag.
 * Imported jobs with no contact are paused (kept, not deleted) so they leave the live list.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('jobs', 'has_contact')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->boolean('has_contact')->default(false); // last column: instant on MariaDB 10.3, no table copy
                $table->index(['status', 'has_contact', 'published_at'], 'jobs_status_contact_published_idx');
            });
        }

        DB::table('jobs')->where('source_metadata->contact_policy', 'public_business_contact')->update(['has_contact' => true]);

        DB::table('jobs')
            ->whereIn('listing_origin', ['external', 'affiliate', 'partner'])
            ->where('has_contact', false)
            ->where('status', 'active')
            ->update(['status' => 'paused']);
    }

    public function down(): void
    {
        DB::table('jobs')
            ->whereIn('listing_origin', ['external', 'affiliate', 'partner'])
            ->where('has_contact', false)
            ->where('status', 'paused')
            ->update(['status' => 'active']);

        if (Schema::hasColumn('jobs', 'has_contact')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->dropIndex('jobs_status_contact_published_idx');
                $table->dropColumn('has_contact');
            });
        }
    }
};
