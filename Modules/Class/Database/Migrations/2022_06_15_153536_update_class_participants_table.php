<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateClassParticipantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('class_participants', function (Blueprint $table) {
            $table
                ->foreignId('timeMappingId')
                ->nullable()
                ->constrained('class_occurrance_date', 'id')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('class_participants', function (Blueprint $table) {
            $table->dropColumn('timeMappingId');
        });
    }
}
