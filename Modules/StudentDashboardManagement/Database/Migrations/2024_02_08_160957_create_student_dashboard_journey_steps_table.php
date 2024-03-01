<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentDashboardJourneyStepsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_dashboard_journey_steps', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->integer('status')->nullable();
            $table->integer('parent_id')->nullable();
            $table->integer('sequence_id')->nullable();
            $table->string('image')->nullable();
            $table->unsignedBigInteger('stepable_id')->nullable();
            $table->string('stepable_type')->nullable();
            $table->integer('type')->nullable();
            $table->integer('is_published')->nullable();
            $table->integer('is_draft')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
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
        Schema::dropIfExists('student_dashboard_journey_steps');
    }
}
