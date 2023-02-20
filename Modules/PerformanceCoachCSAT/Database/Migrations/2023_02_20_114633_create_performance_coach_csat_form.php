<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePerformanceCoachCsatForm extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('performance_coach_csat_form', function (
            Blueprint $table
        ) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('call_id')
                ->constrained('performance_coach_call_schedules')
                ->cascadeOnDelete();
            $table
                ->foreignId('performance_coach_id')
                ->constrained('users')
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
        Schema::dropIfExists('');
    }
}
