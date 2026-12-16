<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What clients look for before they reach out: level, years, a rate range and how to contact. */
return new class extends Migration
{
    public function up()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            foreach ([
                'experience_level' => fn () => $table->string('experience_level', 20)->nullable(),
                'years_experience' => fn () => $table->string('years_experience', 10)->nullable(),
                'rate_min' => fn () => $table->decimal('rate_min', 12, 2)->nullable(),
                'rate_max' => fn () => $table->decimal('rate_max', 12, 2)->nullable(),
                'rate_unit' => fn () => $table->string('rate_unit', 10)->nullable(),
                'whatsapp' => fn () => $table->string('whatsapp', 32)->nullable(),
                'public_email' => fn () => $table->string('public_email', 190)->nullable(),
                'linkedin_url' => fn () => $table->string('linkedin_url', 255)->nullable(),
                'hidden_at' => fn () => $table->timestamp('hidden_at')->nullable(), // hidden by an admin
            ] as $column => $add) {
                if (!Schema::hasColumn('service_provider_profiles', $column)) {
                    $add();
                }
            }
        });
    }

    public function down()
    {
        Schema::table('service_provider_profiles', function (Blueprint $table) {
            $table->dropColumn(['experience_level', 'years_experience', 'rate_min', 'rate_max', 'rate_unit', 'whatsapp', 'public_email', 'linkedin_url', 'hidden_at']);
        });
    }
};
