<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectsTasksStudentFilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('projects_tasks_student_files', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('file_id');
            $table->string('file_name');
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
        Schema::dropIfExists('projects_tasks_student_files');
    }
}
