<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateNotificationUserTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('notification_user', function(Blueprint $table) {
            $table->datetime('read_at')->nullable();
            $table->tinyInteger('new_comments')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('notification_user', function(Blueprint $table) {
            $table->dropColumn('read_at');
            $table->dropColumn('new_comments');
        });
    }
}
