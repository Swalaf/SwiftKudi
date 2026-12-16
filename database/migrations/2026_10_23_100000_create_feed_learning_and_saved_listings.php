<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive: per-visitor feed impressions/clicks and saves for every listing type. */
class CreateFeedLearningAndSavedListings extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('discovery_impressions')) {
            Schema::create('discovery_impressions', function (Blueprint $table) {
                $table->id();
                // "u:{user id}" for members, "s:{hmac of session}" for visitors; no IP or URL is stored.
                $table->string('visitor_key', 80);
                $table->string('listing_key', 40);
                $table->unsignedInteger('shown_count')->default(0);
                $table->unsignedInteger('click_count')->default(0);
                $table->timestamp('last_shown_at')->nullable();
                $table->timestamp('clicked_at')->nullable();
                $table->timestamps();
                $table->unique(['visitor_key', 'listing_key']);
                $table->index('listing_key');
            });
        }

        if (!Schema::hasTable('saved_listings')) {
            Schema::create('saved_listings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('listing_type', 20);
                $table->unsignedBigInteger('listing_id');
                $table->timestamps();
                $table->unique(['user_id', 'listing_type', 'listing_id']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('saved_listings');
        Schema::dropIfExists('discovery_impressions');
    }
}
