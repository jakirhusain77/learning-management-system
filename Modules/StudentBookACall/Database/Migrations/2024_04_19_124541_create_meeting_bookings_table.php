<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateMeetingBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('meeting_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            $table->text('notes')->nullable();
            $table->json('guests')->nullable();  // Store guests as JSON array
            $table->string('phone')->nullable();
            $table->dateTime('start')->nullable();
            $table->dateTime('end')->nullable();
            $table->unsignedBigInteger('eventTypeId')->nullable();
            $table->string('timeZone')->nullable();
            $table->string('language')->nullable();
            $table->string('location')->nullable();
            $table->json('metadata')->nullable();  // Store metadata as JSON object
            $table->timestamps();

            // Foreign key constraint if needed
            // $table->foreign('eventTypeId')->references('id')->on('event_types')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('meeting_bookings');
    }
}
