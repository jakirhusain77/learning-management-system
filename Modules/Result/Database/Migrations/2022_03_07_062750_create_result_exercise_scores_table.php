<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateResultExerciseScoresTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('result_exercise_scores', static function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('result_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->integer('serial_number');
            $table->float('obtain_marks', 10, 2)->nullable();
            $table->integer('full_marks')->default(10);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('result_exercise_scores');
    }
}
