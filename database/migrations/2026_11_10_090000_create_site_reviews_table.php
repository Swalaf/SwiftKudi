<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Members' own reviews of SwiftKudi. One per member; shown publicly only after an admin approves it. */
class CreateSiteReviewsTable extends Migration
{
    public function up(): void
    {
        Schema::create('site_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('role', 40)->nullable();
            $table->text('comment');
            $table->string('status', 12)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_reviews');
    }
}
