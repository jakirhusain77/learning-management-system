<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateEvaluatorCsatFormReasonMapingMigration extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('evaluator_csat_form_reason_maping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('csat_id')
                ->constrained('evaluator_csat_form', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('reason_id')
                ->constrained('evaluator_csat_form_reason', 'id')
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
        Schema::dropIfExists('evaluator_csat_form_reason_maping');
    }
}
