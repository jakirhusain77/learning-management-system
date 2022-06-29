<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Result\Entities\Result;

class CreateResultsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->constrained('student_assignments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('evaluator_id')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->integer('status')->default(Result::ACTIVE);
            $table->integer('plagiarism_result')->nullable();
            $table->string('plagiarism_result_file')->nullable();
            $table->datetime('submitted_date')->nullable();
            $table->string('submitted_file')->nullable();
            $table->string('feedback_file')->nullable();
            $table->string('feedback_file_original_name')->nullable();
            $table->string('feedback_link')->nullable();
            $table->timestamp('mail_notification_sent_date')->nullable();
            $table->datetime('evaluation_date')->nullable();
            $table->integer('is_email_sent')->default(Result::EMAIL_NOT_SENT);
            $table->text('feedback_to_student')->nullable();
            $table->boolean('is_review_done')->default(Result::REVIEW_NOT_DONE);
            $table->integer('waive_marks')->nullable();
            $table->boolean('feature_assignment')->default(false);
            $table->string('reason')->nullable();
            $table->text('resubmission_feedback')->nullable();
            $table->integer('bootcamp_id')->nullable();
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
        Schema::dropIfExists('results');
    }
}
