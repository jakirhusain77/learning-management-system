<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePerformanceCoachBlockSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('performance_coach_block_slots', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('performance_coach_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table
                ->foreignId('slot_id')
                ->constrained('performance_coach_slots')
                ->cascadeOnDelete();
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
        Schema::dropIfExists('performance_coach_block_slots');
    }
}
