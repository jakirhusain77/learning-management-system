<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMockQuestionTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('course_optional_questions', function (Blueprint $table) {
            $table->id();
            $table
            ->foreignId('course_id')
            ->constrained('courses', 'id');
            $table->text('question');
            $table->boolean('is_mandatory')->default(1);
            $table->boolean('status');
            $table
                ->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'id');
                $table
                ->foreignId('updated_by')
                ->nullable()
                ->constrained('users', 'id');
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
        Schema::dropIfExists('course_optional_questions');
    }
}
