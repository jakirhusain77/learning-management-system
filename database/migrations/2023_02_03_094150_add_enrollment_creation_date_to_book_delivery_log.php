<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEnrollmentCreationDateToBookDeliveryLog extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('book_delivery_log', static function (Blueprint $table) {
            $table->timestamp('enrollment_creation_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('book_delivery_log', static function (Blueprint $table) {
            $table->dropColumn('enrollment_creation_date');
        });
    }
}
