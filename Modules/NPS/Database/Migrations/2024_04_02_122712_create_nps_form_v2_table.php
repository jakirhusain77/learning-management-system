<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNpsFormV2Table extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nps_form_v2', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table->string('survey_type');
            $table->integer('rating')->nullable();
            $table->string('reason')->nullable();
            $table->string('experience')->nullable();
            $table->string('suggestions')->nullable();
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
        Schema::dropIfExists('nps_form_v2');
    }
}
