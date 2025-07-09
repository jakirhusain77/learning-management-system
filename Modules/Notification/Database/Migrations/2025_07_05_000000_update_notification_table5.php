<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateNotificationUserTable5 extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('notification', function( Blueprint $table) {
            $table->integer('status')->default(0)->after('sent_at')->comment('0 => pending, 1 => sent');
            $table->text('request_data')->nullable()->after('sent_at')->comment('request data');
           
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('notification', function( Blueprint $table) {
            $table->dropColumn('status');
            $table->dropColumn('request_data');
        });
    }
}
