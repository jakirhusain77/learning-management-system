<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddClassesForFrontendToPerformanceCoachCallCategoriesTable extends
    Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('performance_coach_call_categories', function (
            Blueprint $table
        ) {
            $table
                ->longText('classes_for_frontend')
                ->nullable()
                ->after('name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('performance_coach_call_categories', function (
            Blueprint $table
        ) {
            $table->dropColumn('classes_for_frontend');
        });
    }
}
