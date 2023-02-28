<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePerformanceCoachCsatFormReasonMapping extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_csat_form_reason_mapping', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('csat_id')
                ->constrained('performance_coach_csat_form', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('reason_id')
                ->constrained('performance_coach_csat_form_reason', 'id')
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
        Schema::dropIfExists('');
    }
}
