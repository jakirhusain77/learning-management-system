<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNotificationCommentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('notification_comments', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('notification_id')
                ->constrained('notification', 'id')
                ->cascadeOnDelete();
            $table->integer('parent_id')->nullable();
            $table->text('comment');
            $table
                ->foreignId('created_by')
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->enum('user_type', ['admin', 'student'])->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table
                ->foreignId('deleted_by')
                ->nullable()
                ->constrained('users', 'id')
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
        Schema::dropIfExists('notification_comments');
    }
}
