<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Class\Entities\Classes;

class CreateClassesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->integer('duration');
            $table->string('recommended_reading');
            $table->char('status',Classes::ONN);
            $table->string('zoom_id')->nullable();
            $table->string('zoom_uuid')->nullable();
            $table->text('zoom_start_url')->nullable();
            $table->text('zoom_join_url')->nullable();
            $table->string('zoom_password')->nullable();
            $table->tinyInteger('zoom_host_video')->nullable();
            $table->tinyInteger('zoom_mute_upon_entry')->nullable();
            $table->string('zoom_auto_recording')->nullable();
            $table->integer('zoom_account')->nullable();    //This would be a foreign key of ZoomApiConfig table
            $table->text('RecurrenceData')->nullable();
            $table
                ->foreignId('created_by')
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
        Schema::dropIfExists('classes');
    }
}
