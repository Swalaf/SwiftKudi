<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per member per listing they reached through its contact details (imported jobs,
 * services, products). Counts towards the monthly free try; going back to the same listing is free.
 */
class CreatePassUsageTable extends Migration
{
    public function up(): void
    {
        Schema::create('pass_usage', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->onDelete('cascade');
            $t->string('action', 20);
            $t->string('listing_type', 20);
            $t->unsignedBigInteger('listing_id');
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'listing_type', 'listing_id']);
            $t->index(['user_id', 'action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pass_usage');
    }
}
