<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBatchNotificationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('batch_notification', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('notification_id')
                ->constrained('notification', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('batch_id')
                ->constrained('course_batches', 'id')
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
        Schema::dropIfExists('batch_notification');
    }
}
