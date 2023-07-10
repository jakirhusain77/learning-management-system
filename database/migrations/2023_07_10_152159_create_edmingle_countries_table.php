<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEdmingleCountriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('edmingle_countries', function (Blueprint $table) {
            $table->id();
            $table->integer('country_code_id');
            $table->string('code',50);
            $table->string('name',255);
            $table->string('dial_code',255);
            $table->text('flag_svg_url');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('edmingle_countries');
    }
}
