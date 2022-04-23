<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateEvaluatorCsatFormMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('evaluator_csat_form', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('result_id')
                ->constrained('results', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('evaluator_id')
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->integer('rating');
            $table->string('other_option')->nullable();
            $table->string('comment')->nullable();
            $table->string('status')->nullable();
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
        Schema::dropIfExists('evaluator_csat_form');
    }
}
