<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateClassTopicAndTypeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('class_topic_and_type', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('class_id')
                ->constrained('classes','id')
                ->cascadeOnDelete();
            $table->string('type');
            $table->longText('topic');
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
        Schema::dropIfExists('class_topic_and_type');
    }
}
