<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Enrollment\Entities\Enrollment;

class AddIsBatchMigratedToEnrollmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('enrollments', function (Blueprint $table) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->tinyInteger('is_batch_migrated')->default(Enrollment::BATCH_NOT_MIGRATED)->after('batch_assigned_by');
            });
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('is_batch_migrated');
        });
    }
}
