<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Listings are always filtered by status and date; index those so pages don't scan every row. */
return new class extends Migration
{
    private array $indexes = [
        'jobs' => ['jobs_status_published_idx' => ['status', 'published_at'], 'jobs_status_created_idx' => ['status', 'created_at']],
        'professional_services' => ['ps_status_created_idx' => ['status', 'created_at']],
        'digital_products' => ['dp_active_created_idx' => ['is_active', 'created_at']],
    ];

    public function up()
    {
        foreach ($this->indexes as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($indexes as $name => $columns) {
                if (array_diff($columns, Schema::getColumnListing($table)) || $this->exists($table, $name)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    public function down()
    {
        foreach ($this->indexes as $table => $indexes) {
            foreach (array_keys($indexes) as $name) {
                if (Schema::hasTable($table) && $this->exists($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function exists(string $table, string $name): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('{$table}')"))->contains(fn ($i) => $i->name === $name);
        }

        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]));
    }
};
