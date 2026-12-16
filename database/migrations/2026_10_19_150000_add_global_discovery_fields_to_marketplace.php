<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $listingTables = [
        'jobs',
        'professional_services',
        'digital_products',
        'growth_listings',
        'tasks',
    ];

    public function up(): void
    {
        foreach ($this->listingTables as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'listing_origin')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->string('listing_origin', 20)->default('native')->index();
                $table->string('country_code', 2)->nullable()->index();
                $table->string('region')->nullable();
                $table->string('city')->nullable()->index();
                $table->string('currency_code', 3)->default('NGN')->index();
                $table->string('language_code', 12)->default('en')->index();
                $table->string('delivery_mode', 20)->default('remote')->index();
                $table->string('source_name')->nullable();
                $table->text('source_url')->nullable();
                $table->string('source_reference')->nullable()->index();
                $table->timestamp('source_checked_at')->nullable();
                $table->timestamp('source_expires_at')->nullable()->index();
                $table->string('external_provider_name')->nullable();
                $table->text('external_contact_url')->nullable();
                $table->boolean('is_claimed')->default(false)->index();
                $table->timestamp('claimed_at')->nullable();
                $table->string('affiliate_network')->nullable();
                $table->text('affiliate_url')->nullable();
                $table->boolean('affiliate_disclosure')->default(false);
                $table->json('source_metadata')->nullable();
            });
        }

        if (Schema::hasTable('service_provider_profiles') && !Schema::hasColumn('service_provider_profiles', 'country_code')) {
            Schema::table('service_provider_profiles', function (Blueprint $table) {
                $table->string('country_code', 2)->nullable()->index();
                $table->string('region')->nullable();
                $table->string('city')->nullable()->index();
                $table->string('currency_code', 3)->default('NGN');
                $table->string('timezone')->nullable();
                $table->boolean('works_remotely')->default(true)->index();
                $table->json('service_countries')->nullable();
            });
        }
    }

    public function down(): void
    {
        $listingColumns = [
            'listing_origin', 'country_code', 'region', 'city', 'currency_code',
            'language_code', 'delivery_mode', 'source_name', 'source_url',
            'source_reference', 'source_checked_at', 'source_expires_at',
            'external_provider_name', 'external_contact_url', 'is_claimed',
            'claimed_at', 'affiliate_network', 'affiliate_url',
            'affiliate_disclosure', 'source_metadata',
        ];

        foreach ($this->listingTables as $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'listing_origin')) {
                continue;
            }
            foreach ($listingColumns as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }

        if (Schema::hasTable('service_provider_profiles')) {
            foreach (['country_code', 'region', 'city', 'currency_code', 'timezone', 'works_remotely', 'service_countries'] as $column) {
                if (Schema::hasColumn('service_provider_profiles', $column)) {
                    Schema::table('service_provider_profiles', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
};
