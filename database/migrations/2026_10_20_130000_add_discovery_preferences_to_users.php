<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddDiscoveryPreferencesToUsers extends Migration
{
 public function up(): void {
  if (!Schema::hasColumn('users','discovery_country')) Schema::table('users',fn(Blueprint $table)=>$table->string('discovery_country',2)->nullable());
  if (!Schema::hasColumn('users','onboarding_goal')) Schema::table('users',fn(Blueprint $table)=>$table->string('onboarding_goal',40)->nullable());
 }
 public function down(): void { Schema::table('users',function(Blueprint $table){$table->dropColumn(['discovery_country','onboarding_goal']);}); }
}
