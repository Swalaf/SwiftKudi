<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_outbound_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('listing_type', 30);
            $table->unsignedBigInteger('listing_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_hash', 64)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('referrer_host')->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->boolean('is_affiliate')->default(false);
            $table->timestamps();

            $table->index(['listing_type', 'listing_id', 'created_at'], 'outbound_listing_date_index');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_outbound_clicks');
    }
};
