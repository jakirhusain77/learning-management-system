<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePackageCourseMappingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('package_course_mappings', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('package_id')
                ->constrained('packages', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('course_id')
                ->constrained('courses', 'id')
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
        Schema::dropIfExists('package_course_mappings');
    }
}
