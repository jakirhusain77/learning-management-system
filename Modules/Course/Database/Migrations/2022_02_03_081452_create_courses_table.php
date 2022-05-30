<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Course\Entities\Course;

class CreateCoursesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->boolean('status')->default(Course::STATUS_PENDING);
            $table->string('course_name')->unique();
            $table->integer('duration_days');
            $table
                ->foreignId('course_category_id')
                ->nullable()
                ->constrained('course_categories', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('default_evaluator_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('default_written_evaluator_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('student_coach_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('student_writing_coach_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('freelance_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('placement_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->tinyInteger('course_type')->default(Course::SIMPLE_COURSE);
            $table
                ->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('updated_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('courses');
    }
}
