<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBatchIdToCourseFeaturedAssignmentMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('course_featured_assignment_mapping', function (Blueprint $table) {
            $table
                ->foreignId('batch_id')
                ->nullable()
                ->constrained('course_batches', 'id')
                ->cascadeOnDelete()
                ->after('course_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('course_featured_assignment_mapping', function (Blueprint $table) {
            $table->dropColumn('batch_id');
        });
    }
}
