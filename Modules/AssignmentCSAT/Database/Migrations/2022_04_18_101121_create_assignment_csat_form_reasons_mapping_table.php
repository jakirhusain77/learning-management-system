<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAssignmentCsatFormReasonsMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('assignment_csat_form_reasons_mapping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('csat_id')
                ->constrained('assignment_csat_form', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('reason_id')
                ->constrained('assignment_csat_form_reasons', 'id')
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
        Schema::dropIfExists('assignment_csat_form_reasons_mapping');
    }
}
