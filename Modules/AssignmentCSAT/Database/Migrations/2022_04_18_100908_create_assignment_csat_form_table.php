<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAssignmentCsatFormTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('assignment_csat_form', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('enrollment_id')
                ->nullable()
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
            $table
                ->foreignId('package_id')
                ->nullable()
                ->constrained('packages', 'id')
                ->cascadeOnDelete();
            $table->integer('rating');
            $table->string('other')->nullable();
            $table->string('comment')->nullable();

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
        Schema::dropIfExists('assignment_csat_form');
    }
}
