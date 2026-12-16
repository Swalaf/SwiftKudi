<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreatePlatformFeePurchasesTable extends Migration {
 public function up(){Schema::create('platform_fee_purchases',function(Blueprint $t){
  $t->id();$t->unsignedBigInteger('user_id')->index();$t->string('reference')->unique();$t->string('fee_key');
  $t->unsignedBigInteger('amount_minor');$t->string('currency',3)->default('NGN');$t->string('status')->default('pending');
  $t->text('authorization_url')->nullable();$t->string('provider_transaction_id')->nullable()->unique();$t->timestamp('paid_at')->nullable();$t->timestamps();
 });}
 public function down(){Schema::dropIfExists('platform_fee_purchases');}
}
