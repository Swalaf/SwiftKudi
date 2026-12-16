<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_milestones', function (Blueprint $table) {
            $table->text('dispute_reason')->nullable();
            $table->unsignedBigInteger('disputed_by')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->string('dispute_status_before', 30)->nullable();
            $table->text('resolution_note')->nullable();
            $table->decimal('platform_fee', 12, 2)->default(0);
        });

        Schema::create('contract_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('reviewer_id');
            $table->unsignedBigInteger('reviewee_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'reviewer_id']);
            $table->index('reviewee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_reviews');
        Schema::table('contract_milestones', function (Blueprint $table) {
            $table->dropColumn(['dispute_reason', 'disputed_by', 'disputed_at', 'dispute_status_before', 'resolution_note', 'platform_fee']);
        });
    }
};
