<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCourseCriteriasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_criterias', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('course_id')
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table->integer('minimum_exercises')->nullable();
            $table->integer('each_exercises_marks')->nullable();
            $table->integer('min_attempt_exercises_percent')->nullable();
            $table->integer('no_writing_assignments')->nullable();
            $table->integer('writing_assignments_marks')->nullable();
            $table->boolean('lms_mcq')->default(false);
            $table->integer('pass_marks_needed_percent');
            $table->integer('pass_marks_needed');
            $table->integer('total_marks');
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
        Schema::dropIfExists('course_criterias');
    }
}
