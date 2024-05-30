<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DropForeignKeyFromScheduleIdInBookACallUserEvents extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('book_a_call_user_events', function (Blueprint $table) {
            // Dropping foreign key constraint
            $table->dropForeign(['schedule_id']);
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
            // Add the foreign key constraint back if needed
            if (Schema::hasColumn('book_a_call_user_events', 'schedule_id')) {
                $table->dropForeign(['schedule_id']);
            }

        });
    }
}
