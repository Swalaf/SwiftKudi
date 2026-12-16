<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
class SeparateMarketplaceListingKinds extends Migration
{
 public function up():void {
  Schema::table('digital_products',fn(Blueprint $t)=>$t->string('product_kind',20)->default('digital')->index());
  Schema::table('professional_services',fn(Blueprint $t)=>$t->string('provider_kind',20)->default('professional')->index());
  Schema::table('service_provider_profiles',fn(Blueprint $t)=>$t->string('provider_kind',20)->default('professional')->index());
  DB::table('digital_products')->whereIn('category_id',DB::table('marketplace_categories')->where('type','physical_product')->pluck('id'))->update(['product_kind'=>'physical']);
 }
 public function down():void {
  Schema::table('digital_products',fn(Blueprint $t)=>$t->dropColumn('product_kind'));
  Schema::table('professional_services',fn(Blueprint $t)=>$t->dropColumn('provider_kind'));
  Schema::table('service_provider_profiles',fn(Blueprint $t)=>$t->dropColumn('provider_kind'));
 }
}
