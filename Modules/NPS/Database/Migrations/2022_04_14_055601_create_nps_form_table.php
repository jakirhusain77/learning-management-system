<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\NPS\Entities\NPSForm;

class CreateNpsFormTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('nps_form', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('enrollment_id')
                ->constrained('enrollments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('course_id')
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('batch_id')
                ->constrained('course_batches', 'id')
                ->cascadeOnDelete();
            $table->string('survey_type')->default(NPSForm::SURVEY_TYPE_1);
            $table->integer('rating')->nullable();
            $table->string('reason')->nullable();
            $table->string('experience')->nullable();
            $table->string('suggestions')->nullable();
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
        Schema::dropIfExists('nps_form');
    }
}
