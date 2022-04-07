<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStudentInternalNotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('student_internal_notes', function (Blueprint $table) {
            $table->id();
            $table->integer('student_id');
            $table->string('notes');
            $table->integer('history_tab_id')->nullable();
            $table->enum('status', ['P', 'A', 'D'])->default('A');
            $table->enum('is_edited', ['Y', 'N'])->default('N');
            $table
                ->foreignId('created_by')
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('updated_by')
                ->nullable()
                ->constrained('users', 'id')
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
        Schema::dropIfExists('student_internal_notes');
    }
}
