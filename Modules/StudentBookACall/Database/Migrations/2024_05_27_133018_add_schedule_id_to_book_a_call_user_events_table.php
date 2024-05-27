<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddScheduleIdToBookACallUserEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('book_a_call_user_events', function (Blueprint $table) {
            // Add the foreign key column
            $table->unsignedBigInteger('schedule_id')->after('event_id');

            // Add the foreign key constraint and index in the same chain
            $table->foreign('schedule_id')
                  ->references('id')
                  ->on('book_a_call_user_availabilities')
                  ->onDelete('cascade');

            $table->index('schedule_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
       public function down()
    {
        Schema::table('book_a_call_user_events', function (Blueprint $table) {
            // Drop the foreign key and index
            $table->dropForeign(['schedule_id']);
            $table->dropIndex(['schedule_id']);

            // Drop the column
            $table->dropColumn('schedule_id');
        });
    }

}
