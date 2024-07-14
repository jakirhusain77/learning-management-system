<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddAdminTimezoneToEventBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('book_a_call_meetings', function (Blueprint $table) {
            // Add the new column adminTimeZone
            $table->string('attendeeTimeZone')->nullable()->after('meeting_status');
            $table->string('adminTimeZone')->nullable()->after('attendeeTimeZone');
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
            $table->dropColumn('attendeeTimeZone');
            $table->dropColumn('adminTimeZone');
        });
    }
}
