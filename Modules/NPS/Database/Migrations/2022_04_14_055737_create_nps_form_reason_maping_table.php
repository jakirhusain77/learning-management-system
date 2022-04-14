<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNpsFormReasonMapingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nps_form_reason_maping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('nps_id')
                ->constrained('nps_form', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('reason_id')
                ->constrained('nps_form_reason', 'id')
                ->cascadeOnDelete();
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
        Schema::dropIfExists('nps_form_reason_maping');
    }
}
