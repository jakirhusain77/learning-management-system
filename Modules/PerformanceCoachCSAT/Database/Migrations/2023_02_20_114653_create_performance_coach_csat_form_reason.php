<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;

class CreatePerformanceCoachCsatFormReason extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_csat_form_reason', function (
            Blueprint $table
        ) {
            $table->id();
            $table->string('question');
            $table->integer('parent_id')->nullable();
            $table->string('is_common')->default(PerformanceCoachCSATFormReason::NOT_COMMON);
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
        Schema::dropIfExists('');
    }
}
