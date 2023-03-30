<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUpdatedByToBookDeliveryLog extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('book_delivery_log', function (Blueprint $table) {
            $table->boolean('generation_type')->default(false);
            $table->longText('comment')->nullable();
            $table
                ->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('book_delivery_log', function (Blueprint $table) {
            $table->dropColumn('generation_type');
            $table->dropColumn('comment');
        });
    }
}
