<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class NpsFormReasonMappingV2AddQuestionId extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('nps_form_reason_mapping_v2', function (Blueprint $table) {
            $table
                ->foreignId('reason_parent_id')
                ->constrained('nps_form_reason', 'id')
                ->after('reason_id')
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
        Schema::table('nps_form_reason_mapping_v2', function (Blueprint $table) {
            $table->dropForeign(['reason_parent_id']);
            $table->dropColumn('reason_parent_id');
        });
    }
}
