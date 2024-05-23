<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTeamsIsColumnToBookACallMeetingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('book_a_call_meetings', function (Blueprint $table) {
            // $table->unsignedBigInteger('team_id')->default(0)->after('event_id');
            // $table->unsignedBigInteger('course_id')->after('team_id');
            // $table->foreign('team_id')->references('id')->on('teams')->onDelete('cascade');
            // $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('book_a_call_meetings', function (Blueprint $table) {
            // $table->dropForeign(['team_id']);
            // $table->dropColumn('team_id');
            // $table->dropForeign(['course_id']);
            // $table->dropColumn('course_id');
        });
    }
}
