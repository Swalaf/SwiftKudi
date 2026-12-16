<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreatePersonalExperienceTables extends Migration {
 public function up(){
  Schema::create('discovery_feedback',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->onDelete('cascade');$t->string('listing_type',20);$t->unsignedBigInteger('listing_id');$t->string('action',30);$t->string('provider_key',64)->nullable();$t->timestamps();$t->unique(['user_id','listing_type','listing_id','action'],'discovery_feedback_unique');});
  Schema::create('contact_attempts',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->onDelete('cascade');$t->string('listing_type',20);$t->unsignedBigInteger('listing_id');$t->string('channel',20);$t->string('outcome',30)->default('prepared');$t->text('message')->nullable();$t->timestamp('remind_at')->nullable();$t->timestamp('reminded_at')->nullable();$t->timestamps();$t->index(['user_id','created_at']);});
  Schema::create('assistance_requests',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->onDelete('cascade');$t->string('kind',30);$t->text('brief');$t->string('status',30)->default('requested');$t->decimal('quote_amount',12,2)->nullable();$t->text('deliverables')->nullable();$t->text('delivery')->nullable();$t->timestamp('due_at')->nullable();$t->timestamp('paid_at')->nullable();$t->timestamp('refunded_at')->nullable();$t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();});
  Schema::create('assistance_events',function(Blueprint $t){$t->id();$t->foreignId('assistance_request_id')->constrained()->onDelete('cascade');$t->foreignId('user_id')->constrained();$t->string('action',30);$t->text('note')->nullable();$t->timestamps();});
 }
 public function down(){foreach(['assistance_events','assistance_requests','contact_attempts','discovery_feedback'] as $table)Schema::dropIfExists($table);}
}
