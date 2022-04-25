<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Class\Entities\ClassOccurranceDate;

class CreateClassOccurranceDateTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('class_occurrance_date', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('class_id')
                ->constrained('classes','id')
                ->cascadeOnDelete();
            $table->string('occurrence_id')->nullable();
            $table->dateTime('class_start');
            $table->dateTime('class_end')->nullable();
            $table->string('uuid')->nullable();
            $table->text('csat_link')->nullable();
            $table->string('zoom_sync')->default(ClassOccurranceDate::PENDING);
            $table->integer('job_id')->nullable();
            $table->char('manual_sync')->nullable();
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
        Schema::dropIfExists('class_occurrance_date');
    }
}
