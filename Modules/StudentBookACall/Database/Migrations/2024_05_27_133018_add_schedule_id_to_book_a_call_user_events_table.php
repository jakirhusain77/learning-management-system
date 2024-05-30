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
                $table
                ->foreignId('schedule_id')
                ->nullable()
                ->after('event_id')
                ->constrained('book_a_call_user_availabilities')
                ->cascadeOnDelete();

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

        });
    }

}
