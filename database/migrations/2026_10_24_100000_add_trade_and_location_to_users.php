<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'primary_trade')) $table->string('primary_trade', 100)->nullable();
            if (!Schema::hasColumn('users', 'provider_kind')) $table->string('provider_kind', 20)->nullable();
            if (!Schema::hasColumn('users', 'state')) $table->string('state', 60)->nullable();
            if (!Schema::hasColumn('users', 'city')) $table->string('city', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['primary_trade', 'provider_kind', 'state', 'city']);
        });
    }
};
