<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Assignment\Entities\Assignment;

class CreateAssignmentLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('assignment_log', function (Blueprint $table) {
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
            $table->string('assignment_download_file')->nullable();
            $table->integer('plagiarism');
            $table->integer('word_count');
            $table->integer('ref_assignment_no')->nullable();
            $table->integer('status')->default(Assignment::STATUS_ACTIVE);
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
        Schema::dropIfExists('assignment_log');
    }
}
