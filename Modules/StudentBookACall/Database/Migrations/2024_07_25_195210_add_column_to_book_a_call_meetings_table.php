<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnToBookACallMeetingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
     public function up()
    {
        Schema::table('book_a_call_meetings', function (Blueprint $table) {
            $table->string('recording_url')->after('meeting_link')->nullable(); // Adding nullable() in case some records don't have this value initially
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
            $table->dropColumn('recording_url');
        });
    }
}
