<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateOpportunityCollectionTables extends Migration
{
 public function up(): void {
  Schema::create('opportunity_candidates', function(Blueprint $t) {
   $t->id(); $t->string('source_key',80); $t->string('reference',255); $t->string('fingerprint',64)->index();
   $t->string('kind',30); $t->string('title'); $t->text('summary'); $t->text('source_url');
   $t->string('status',30)->default('pending')->index(); $t->json('payload');
   $t->timestamp('published_at')->nullable(); $t->timestamp('deadline')->nullable(); $t->dateTime('checked_at');
   $t->json('eligible_countries')->nullable(); $t->boolean('worldwide')->default(false);
   $t->text('review_note')->nullable(); $t->text('evidence_url')->nullable(); $t->timestamps();
   $t->unique(['source_key','reference']);
  });
  Schema::create('opportunity_collection_runs',function(Blueprint $t){
   $t->id();$t->string('source_key',80)->index();$t->string('status',30);$t->unsignedInteger('fetched')->default(0);
   $t->unsignedInteger('accepted')->default(0);$t->text('error')->nullable();$t->timestamps();
  });
 }
 public function down():void { Schema::dropIfExists('opportunity_collection_runs');Schema::dropIfExists('opportunity_candidates'); }
}
