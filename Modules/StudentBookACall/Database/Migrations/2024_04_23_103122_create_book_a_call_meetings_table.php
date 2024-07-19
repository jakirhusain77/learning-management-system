<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBookACallMeetingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('book_a_call_meetings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('meeting_id');
            $table->string('meeting_title');
            $table->unsignedBigInteger('event_id');
            $table->date('meeting_date');
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('course_id')->nullable();
            $table->enum('event_status', ['0', '1'])->default('1');
            $table->enum('meeting_status', ['ACCEPTED', 'PENDING', 'REJECTED', 'MISSED', 'CANCELLED']);
            $table->unsignedBigInteger('student_id');
            $table->text('student_comment')->nullable();
            $table->enum('student_option', [
                'Student/I have missed this meeting',
                'Instructor Not joined',
                'Technical Issue',
                'Others'
            ]);
            $table->unsignedBigInteger('instructor_id');
            $table->text('instructor_comment')->nullable();
            $table->enum('instructor_option', [
                'Student have missed this meeting',
                'Instructor/I have not joined',
                'Technical Issue',
                'Others'
            ]);
            $table->string('meeting_link')->nullable();
            $table->string('meeting_description')->nullable();
            $table->json('metadata')->nullable();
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
        Schema::dropIfExists('book_a_call_meetings');
    }
}
