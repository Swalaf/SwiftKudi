<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateAdminObservabilityTables extends Migration {
 public function up(){
  if(!Schema::hasTable('site_activity_events')) Schema::create('site_activity_events',function(Blueprint $t){
   $t->bigIncrements('id');$t->string('visitor_hash',64)->index();$t->unsignedBigInteger('user_id')->nullable()->index();
   $t->string('route_name',120);$t->string('feature',40)->index();$t->string('country_code',2)->nullable();$t->string('referrer_host',255)->nullable();
   $t->string('device',16);$t->unsignedSmallInteger('status_code');$t->unsignedInteger('duration_ms');$t->timestamp('created_at')->index();
  });
  if(!Schema::hasTable('discovery_source_controls')) Schema::create('discovery_source_controls',function(Blueprint $t){
   $t->string('source_key',100)->primary();$t->boolean('enabled')->default(true);$t->timestamp('requested_at')->nullable();$t->timestamp('started_at')->nullable();$t->timestamp('completed_at')->nullable();$t->string('last_result',1000)->nullable();$t->timestamps();
  });
  if(!Schema::hasTable('admin_operation_events')) Schema::create('admin_operation_events',function(Blueprint $t){
   $t->bigIncrements('id');$t->unsignedBigInteger('user_id')->nullable();$t->string('action',100);$t->string('subject',150);$t->text('note')->nullable();$t->timestamp('created_at')->index();
  });
 }
 public function down(){Schema::dropIfExists('admin_operation_events');Schema::dropIfExists('discovery_source_controls');Schema::dropIfExists('site_activity_events');}
}
