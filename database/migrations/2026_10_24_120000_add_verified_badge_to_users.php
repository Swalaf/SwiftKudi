<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });
        // Older installs created user_verifications with a different shape; make sure the columns this flow uses exist.
        if (!Schema::hasTable('user_verifications')) {
            Schema::create('user_verifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('id_number')->nullable();
                $table->string('id_type')->nullable();
                $table->string('id_document_path')->nullable();
                $table->string('selfie_path')->nullable();
                $table->timestamp('id_verified_at')->nullable();
                $table->string('status')->default('pending');
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('user_verifications', function (Blueprint $table) {
                foreach (['id_number', 'id_type', 'id_document_path', 'selfie_path', 'status', 'rejection_reason'] as $column) {
                    if (!Schema::hasColumn('user_verifications', $column)) {
                        $column === 'rejection_reason' ? $table->text($column)->nullable() : $table->string($column)->nullable();
                    }
                }
                if (!Schema::hasColumn('user_verifications', 'id_verified_at')) $table->timestamp('id_verified_at')->nullable();
                if (!Schema::hasColumn('user_verifications', 'verified_by')) $table->unsignedBigInteger('verified_by')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('verified_at');
        });
    }
};
