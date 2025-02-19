<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWebhooksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('webhook_url');
            $table->string('webhook_name')->nullable();
            $table->string('webhook_secret')->nullable();
            $table->foreignId('event_id')
                ->constrained('webhook_events', 'id')
                ->cascadeOnDelete();
            $table->integer('status');
            $table->integer('failure_count')->nullable();
            $table->string('app_name');
            $table
                ->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();

            $table
                ->foreignId('updated_by')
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
        Schema::dropIfExists('webhooks');
    }
}
