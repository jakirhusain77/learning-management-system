<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;

class AddIsAdditionalToBookDeliveryLog extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('book_delivery_log', static function (Blueprint $table) {
            $table
                ->string('is_additional')
                ->default(BookDeliveryLog::IS_NOT_ADDITIONAL);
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
            $table->dropColumn('is_additional');
        });
    }
}
