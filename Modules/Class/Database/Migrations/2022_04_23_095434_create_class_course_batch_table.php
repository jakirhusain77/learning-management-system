<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateClassCourseBatchTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('class_course_batch', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('class_course_mapping_id')
                ->constrained('class_course_mapping','id')
                ->cascadeOnDelete();
            $table
                ->foreignId('batch_id')
                ->nullable()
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
        Schema::dropIfExists('class_course_batch');
    }
}
