<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ModifyCourseIdInMeetingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         Schema::table('book_a_call_meetings', function (Blueprint $table) {
            // Make the column nullable
            $table->unsignedBigInteger('course_id')->nullable()->change();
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
            // Make the column not nullable
            $table->unsignedBigInteger('course_id')->nullable(false)->change();
        });
    }
}
