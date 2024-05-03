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
            $table->unsignedBigInteger('meeting_id');
            $table->string('meeting_title');
            $table->unsignedBigInteger('event_id');
            $table->date('meeting_date');
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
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


            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('instructor_id')->references('id')->on('users')->onDelete('cascade');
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
