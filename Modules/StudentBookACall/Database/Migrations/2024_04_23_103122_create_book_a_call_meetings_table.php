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
            $table->id();

            $table->string('userId');
            $table->integer('organizationId');
            $table->unsignedBigInteger('eventId');
            $table->unsignedBigInteger('scheduleId');
            $table->string('uuid');
              $table->string('title');
            $table->dateTime('startTime')->nullable();
            $table->dateTime('endTime')->nullable();
            $table->string('location');
            $table->enum('status', ['ACCEPTED', 'PENDING', 'REJECTED', 'MISSED', 'CANCELLED']);
            $table->unsignedBigInteger('studentId');
            // $table->text('student_comment')->nullable();
            // $table->enum('student_option', [
            //     'Student/I have missed this meeting',
            //     'Instructor Not joined',
            //     'Technical Issue',
            //     'Others'
            // ]);
            $table->unsignedBigInteger('instructor_id');
            $table->text('instructor_comment')->nullable();
            $table->text('cancelationReason')->nullable();
            $table->text('rejectionReason')->nullable();
            $table->tinyInteger('isReschedule')->nullable();
            $table->text('metadata')->nullable();
            $table->text('responses')->nullable();
            $table->tinyInteger('isRecorded');

            // $table->enum('instructor_option', [
            //     'Student have missed this meeting',
            //     'Instructor/I have not joined',
            //     'Technical Issue',
            //     'Others'
            // ]);
            $table->string('meetingUrl')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();


            $table->foreign('studentId')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('instructor_id')->references('id')->on('users')->onDelete('cascade');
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
