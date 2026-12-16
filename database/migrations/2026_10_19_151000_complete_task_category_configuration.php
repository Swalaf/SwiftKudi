<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'proof_type' => fn (Blueprint $table) => $table->string('proof_type', 50)->default('screenshot'),
            'min_price' => fn (Blueprint $table) => $table->decimal('min_price', 10, 2)->default(0),
            'max_price' => fn (Blueprint $table) => $table->decimal('max_price', 10, 2)->default(0),
            'min_level' => fn (Blueprint $table) => $table->unsignedInteger('min_level')->default(1),
            'is_featured' => fn (Blueprint $table) => $table->boolean('is_featured')->default(false),
        ];

        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('task_categories', $name)) {
                Schema::table('task_categories', $definition);
            }
        }
    }

    public function down(): void
    {
        foreach (['proof_type', 'min_price', 'max_price', 'min_level', 'is_featured'] as $column) {
            if (Schema::hasColumn('task_categories', $column)) {
                Schema::table('task_categories', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
