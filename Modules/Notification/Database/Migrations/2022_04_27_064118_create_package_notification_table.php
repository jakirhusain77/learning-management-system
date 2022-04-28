<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePackageNotificationTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('package_notification', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('notification_id')
                ->constrained('notification', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('package_id')
                ->constrained('packages', 'id')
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
        Schema::dropIfExists('package_notification');
    }
}
