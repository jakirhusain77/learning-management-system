<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\CourseBatch\Entities\EdmingleBatch;

class AddStatusToEdmingleBatchesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('edmingle_batches', function (Blueprint $table) {
            $table->boolean('status')->default(EdmingleBatch::ACTIVE);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('edmingle_batches', function (Blueprint $table) {

        });
    }
}
