<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCourseEvaluatorMappingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_evaluator_mappings', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('course_id')
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('evaluator_id')
                ->constrained('users', 'id')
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
        Schema::dropIfExists('course_evaluator_mappings');
    }
}
