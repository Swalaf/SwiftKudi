<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvestorsTable extends Migration
{
    public function up()
    {
        Schema::create('investors', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20)->default('wikidata');
            $table->string('source_id', 40);
            $table->string('name', 200);
            $table->string('slug', 120);
            $table->string('type', 20)->index(); // vc, pe, accelerator, incubator, sovereign, development
            $table->string('description', 300)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('country_code', 2)->nullable()->index();
            $table->string('city', 120)->nullable();
            $table->string('website', 300)->nullable();
            $table->string('linkedin', 150)->nullable();
            $table->string('x_handle', 80)->nullable();
            $table->unsignedSmallInteger('founded')->nullable();
            $table->unsignedBigInteger('aum_usd')->nullable();
            $table->string('status', 12)->default('active');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['source', 'source_id']);
            $table->index(['status', 'name']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('investors');
    }
}
