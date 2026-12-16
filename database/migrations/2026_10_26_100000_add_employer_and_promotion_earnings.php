<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Earning features paid to SwiftKudi (never customer money):
 * extra job posts and the Business plan, Urgent tags, applicant contact unlocks,
 * "Featured in your state", the Verified employer badge, and owner-run affiliate/sponsored promotions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedInteger('post_credits')->default(0);
            $t->timestamp('business_until')->nullable();
            $t->timestamp('employer_verified_at')->nullable();
        });
        Schema::table('jobs', function (Blueprint $t) {
            $t->timestamp('urgent_until')->nullable();
            $t->timestamp('applicants_unlocked_at')->nullable();
        });
        Schema::table('service_provider_profiles', function (Blueprint $t) {
            $t->timestamp('featured_until')->nullable();
        });
        Schema::table('user_verifications', function (Blueprint $t) {
            $t->string('kind', 20)->default('person');
            $t->string('business_name')->nullable();
        });
        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20); // affiliate | sponsored
            $t->string('title');
            $t->string('description', 300)->nullable();
            $t->string('url', 2000);
            $t->string('sponsor_name')->nullable();
            $t->string('placement', 30)->default('find_work'); // find_work | dashboard | affiliate_page
            $t->boolean('is_active')->default(true);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamps();
            $t->index(['placement', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
        Schema::table('user_verifications', fn (Blueprint $t) => $t->dropColumn(['kind', 'business_name']));
        Schema::table('service_provider_profiles', fn (Blueprint $t) => $t->dropColumn('featured_until'));
        Schema::table('jobs', fn (Blueprint $t) => $t->dropColumn(['urgent_until', 'applicants_unlocked_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['post_credits', 'business_until', 'employer_verified_at']));
    }
};
