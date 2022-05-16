<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateClassHostTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('class_host', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('class_id')
                ->constrained('classes','id')
                ->cascadeOnDelete();
            $table->string('host_name');
            $table->string('host_email');
            $table->string('linkedin')->nullable();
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
        Schema::dropIfExists('class_host');
    }
}
