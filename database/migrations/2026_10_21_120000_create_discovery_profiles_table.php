<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateDiscoveryProfilesTable extends Migration {
 public function up(){if(!Schema::hasTable('discovery_profiles'))Schema::create('discovery_profiles',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained()->onDelete('cascade');$t->json('preferences');$t->timestamps();});if(!Schema::hasTable('application_profiles'))Schema::create('application_profiles',function(Blueprint $t){$t->id();$t->foreignId('user_id')->unique()->constrained()->onDelete('cascade');$t->text('intro');$t->string('estimated_duration',100)->nullable();$t->timestamps();});}
 public function down(){Schema::dropIfExists('application_profiles');Schema::dropIfExists('discovery_profiles');}
}
