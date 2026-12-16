<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RepairJobViewCounter extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jobs')) {
            return;
        }

        if (Schema::hasColumn('jobs', 'views') && !Schema::hasColumn('jobs', 'views_count')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->renameColumn('views', 'views_count');
            });
        } elseif (!Schema::hasColumn('jobs', 'views_count')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->unsignedBigInteger('views_count')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jobs') && Schema::hasColumn('jobs', 'views_count') && !Schema::hasColumn('jobs', 'views')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->renameColumn('views_count', 'views');
            });
        }
    }
}
