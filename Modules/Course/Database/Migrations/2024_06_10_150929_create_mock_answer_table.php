<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMockAnswerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_optional_question_answers', function (Blueprint $table) {
            $table->id();
            $table
            ->foreignId('enrollment_id')
            ->constrained('enrollments', 'id');
            $table
            ->foreignId('student_id')
            ->constrained('students', 'id');
            $table->text('question');
            $table->text('answer');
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
        Schema::dropIfExists('course_optional_question_answers');
    }
}
