<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CreateStudentAssignmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_assignments', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('enrollment_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->date('submission_last_date')->nullable();
            $table->integer('submit_counter')->default(4);
            $table
                ->integer('status')
                ->default(StudentAssignment::STATUS_ACTIVE)
                ->index();
            $table->integer('number_of_exercises');
            $table->boolean('mandatory')->default(true);
            $table
                ->foreignId('created_by')
                ->constrained('users', 'id')
                ->cascadeOnDelete();

            $table
                ->foreignId('updated_by')
                ->nullable()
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
        Schema::dropIfExists('student_assignments');
    }
}
