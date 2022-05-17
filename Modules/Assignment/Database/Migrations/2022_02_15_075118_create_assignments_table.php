<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Assignment\Entities\Assignment;

class CreateAssignmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('topic_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('assignment_code');
            $table->integer('assignment_type');
            $table->integer('number_of_exercises');
            $table->string('assignment_download_file')->nullable();
            $table->integer('plagiarism');
            $table->integer('word_count');
            $table->integer('ref_assignment_no')->nullable();
            $table->integer('status')->default(Assignment::STATUS_ACTIVE);
            $table->tinyInteger('is_bootcamp_written')->default(0);
            $table
                ->foreignId('package_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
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
        Schema::dropIfExists('assignments');
    }
}
