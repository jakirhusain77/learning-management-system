<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCourseFeaturedAssignmentMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_featured_assignment_mapping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('result_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->constrained('student_assignments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('topic_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->tinyInteger('status');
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
        Schema::dropIfExists('course_featured_assignment_mapping');
    }
}
