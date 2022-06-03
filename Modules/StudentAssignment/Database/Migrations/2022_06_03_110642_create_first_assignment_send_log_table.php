<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateFirstAssignmentSendLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('first_assignment_send_log', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('enrollment_id')
                ->constrained('enrollments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->constrained('student_assignments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('course_id')
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('batch_id')
                ->nullable()
                ->constrained('course_batches', 'id')
                ->cascadeOnDelete();
            $table->date('first_assignment_send_at');
            $table->string('status');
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
        Schema::dropIfExists('first_assignment_send_log');
    }
}
