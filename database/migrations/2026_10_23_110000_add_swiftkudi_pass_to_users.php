<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive: when a member's SwiftKudi Pass runs out (null = no Pass). */
class AddSwiftkudiPassToUsers extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'pass_expires_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('pass_expires_at')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pass_expires_at');
        });
    }
}
