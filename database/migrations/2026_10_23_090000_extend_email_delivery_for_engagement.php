<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: builds the engagement email system on the existing
 * email_delivery_logs and notification_preferences tables.
 */
class ExtendEmailDeliveryForEngagement extends Migration
{
    public function up()
    {
        Schema::table('email_delivery_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('email_delivery_logs', 'category')) {
                $table->string('category', 32)->nullable()->after('subject')->index();
            }
            if (!Schema::hasColumn('email_delivery_logs', 'campaign')) {
                $table->string('campaign', 48)->nullable()->after('category')->index();
            }
            if (!Schema::hasColumn('email_delivery_logs', 'is_optional')) {
                $table->boolean('is_optional')->default(false)->after('campaign');
            }
            if (!Schema::hasColumn('email_delivery_logs', 'dedupe_key')) {
                $table->string('dedupe_key', 191)->nullable()->unique()->after('campaign');
            }
            if (!Schema::hasColumn('email_delivery_logs', 'payload')) {
                $table->longText('payload')->nullable()->after('last_error');
            }
            if (!Schema::hasColumn('email_delivery_logs', 'next_attempt_at')) {
                $table->timestamp('next_attempt_at')->nullable()->after('payload')->index();
            }
            // Frequency caps count a member's recent optional emails.
            $table->index(['user_id', 'is_optional', 'created_at']);
        });

        Schema::table('notification_preferences', function (Blueprint $table) {
            if (!Schema::hasColumn('notification_preferences', 'email_token')) {
                $table->string('email_token', 64)->nullable()->unique()->after('email_frequency');
            }
            if (!Schema::hasColumn('notification_preferences', 'marketing_opt_in_at')) {
                $table->timestamp('marketing_opt_in_at')->nullable()->after('email_token');
            }
            if (!Schema::hasColumn('notification_preferences', 'last_digest_at')) {
                $table->timestamp('last_digest_at')->nullable()->after('marketing_opt_in_at');
            }
        });

        if (!Schema::hasTable('email_suppressions')) {
            Schema::create('email_suppressions', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('reason', 32);
                $table->text('detail')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('email_suppressions');

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropUnique(['email_token']);
            $table->dropColumn(['email_token', 'marketing_opt_in_at', 'last_digest_at']);
        });

        Schema::table('email_delivery_logs', function (Blueprint $table) {
            $table->dropUnique(['dedupe_key']);
            $table->dropIndex(['category']);
            $table->dropIndex(['campaign']);
            $table->dropIndex(['next_attempt_at']);
            $table->dropIndex(['user_id', 'is_optional', 'created_at']);
            $table->dropColumn(['category', 'campaign', 'is_optional', 'dedupe_key', 'payload', 'next_attempt_at']);
        });
    }
}
