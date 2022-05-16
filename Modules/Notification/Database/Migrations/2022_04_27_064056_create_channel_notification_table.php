<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateChannelNotificationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('channel_notification', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('notification_id')
                ->constrained('notification', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('channel_id')
                ->constrained('notification_channel', 'id')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('channel_notification');
    }
}
