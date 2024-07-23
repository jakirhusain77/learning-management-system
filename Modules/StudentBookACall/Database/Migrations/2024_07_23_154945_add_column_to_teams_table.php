<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnToTeamsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
//    public function up()
//     {
//         Schema::table('teams', function (Blueprint $table) {
//             // Drop the existing columns
//             $table->dropColumn(['event_id', 'subject_type']);

//             // Add new columns
//             $table->unsignedBigInteger('team_id')->nullable()->after('id');
//             $table->json('team_members')->after('title')->nullable();
//         });
//     }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    // public function down()
    // {
    //     Schema::table('teams', function (Blueprint $table) {
    //         // Add the dropped columns back
    //         $table->unsignedBigInteger('event_id')->nullable();
    //         $table->string('subject_type')->nullable();

    //         // Drop the newly added columns
    //         $table->dropColumn(['team_id', 'team_members']);
    //     });
    // }
}
