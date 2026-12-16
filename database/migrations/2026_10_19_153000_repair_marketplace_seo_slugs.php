<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['jobs', 'professional_services'] as $table) {
            if (!Schema::hasTable($table)) continue;
            if (!Schema::hasColumn($table, 'slug')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string('slug', 220)->nullable()->unique()->after('id'));
            }
            DB::table($table)->whereNull('slug')->orderBy('id')->select(['id','title'])->chunkById(200, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update(['slug' => Str::limit(Str::slug((string) $row->title) ?: 'listing', 190, '').'-'.$row->id]);
                }
            });
        }
    }

    public function down(): void
    {
        // Repair migrations intentionally preserve columns that application routes require.
    }
};
