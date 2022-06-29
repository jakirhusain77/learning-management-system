<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentAssignmentVideoMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_assignment_video_mapping', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('topic_doc_details_id')
                ->constrained('topic_doc_details', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->nullable()
                ->constrained('student_assignments', 'id')
                ->cascadeOnDelete();
            $table->text('comment');
            $table->integer('rating');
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
        Schema::dropIfExists('student_assignment_video_mapping');
    }
}
