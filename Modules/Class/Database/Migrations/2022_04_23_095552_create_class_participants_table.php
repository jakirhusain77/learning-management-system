<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Class\Entities\ClassParticipants;

class CreateClassParticipantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('class_participants', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('student_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->string('zoom_meetng_id')->nullable();
            $table
                ->foreignId('class_occurrance_date_id')
                ->constrained('class_occurrance_date','id')
                ->cascadeOnDelete();
            $table->integer('zoom_user_id')->nullable();    //This would be a foreign key of ZoomApiConfig table
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('join_time')->nullable();
            $table->string('leave_time')->nullable();
            $table->integer('duration')->nullable();
            $table->char('is_attended',1)->default(ClassParticipants::PENDING);
            $table->dateTime('classDate')->nullable();
            $table->char('filled_up_csat',1)->default(ClassParticipants::OF);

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
        Schema::dropIfExists('class_participants');
    }
}
