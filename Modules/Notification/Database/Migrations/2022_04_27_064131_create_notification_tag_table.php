<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNotificationTagTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('notification_tag', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('notification_id')
                ->constrained('notification', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('tag_id')
                ->constrained('notification_tags', 'id')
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
        Schema::dropIfExists('notification_tag');
    }
}
