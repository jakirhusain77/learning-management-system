<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class NpsPackageDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nps_package_data', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('package_id')->unsigned()->notNull();
            $table->string('package_name')->nullable();
            $table->integer('promoters')->default(0);
            $table->integer('detractors')->default(0);
            $table->integer('total_responses')->default(0);
            $table->integer('total_students')->default(0);
            $table->double('nps')->default(0);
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
        //
    }
}
