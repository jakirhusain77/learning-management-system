<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateEdmingleBatchesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('edmingle_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')
            ->constrained('course_batches', 'id')
            ->cascadeOnDelete();
            $table
                 ->foreignId('course_id')
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table->integer('edmingle_batch_id')->nullable();
            $table->integer('tutor_id')->nullable();
            $table->string('tutor_name')->nullable();
            $table->string('edmingle_batch_name')->nullable();
            $table
                ->foreignId('created_by')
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
        Schema::dropIfExists('edmingle_batches');
    }
}
