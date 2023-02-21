<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIssueReasonAndIssueCommentToPerformanceCoachCallSchedulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table->string('issue_reason')->nullable();
            $table->string('issue_comment')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('performance_coach_call_schedules', function (Blueprint $table) {
            $table->dropColumn('issue_reason');
            $table->dropColumn('issue_comment');
        });
    }
}
