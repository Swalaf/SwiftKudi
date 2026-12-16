<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Browsers of people who are not signed in but asked for job and funding alerts.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_visitors', function (Blueprint $table) {
            $table->id();
            $table->text('endpoint');
            $table->string('endpoint_hash', 64)->unique();
            $table->text('p256dh');
            $table->text('auth_token');
            $table->string('content_encoding', 20)->default('aesgcm');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_visitors');
    }
};
