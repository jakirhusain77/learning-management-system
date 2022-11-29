<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\Enrollment\Entities\Enrollment;

class CreateEnrollmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table
                ->string('enrollment_code')
                ->unique()
                ->nullable();
            $table
                ->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('batch_id')
                ->nullable()
                ->constrained('course_batches', 'id')
                ->cascadeOnDelete();
            $table->integer('status');
            $table
                ->string('batch_assigning_eligibility')
                ->default(Enrollment::ELIGIBLE);
            $table->string('type')->nullable();
            $table->integer('bootcamp_id')->nullable();
            $table->string('bootcamp_name')->nullable();
            $table->boolean('course_activated')->nullable();
            $table->timestamp('enrollment_code_created_at')->nullable();
            $table->timestamp('enrollment_expire_at')->nullable();
            $table
                ->foreignId('batch_assigned_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('course_expiry_date')->nullable();
            $table
                ->foreignId('course_plan_type_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('package_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->integer('is_certified');
            $table
                ->foreignId('certified_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('reference_package')
                ->nullable()
                ->constrained('packages', 'id')
                ->cascadeOnDelete();
            $table->datetime('certified_datetime')->nullable();
            $table->string('certificate_file')->nullable();
            $table->json('passing_criteria')->nullable();
            $table->boolean('is_passing_condition_added')->nullable();
            $table->boolean('request_for_certificate')->nullable();
            $table->decimal('current_percent', 5, 2)->default(0.0);
            $table->decimal('subjective_passing_percent', 5, 2)->nullable();
            $table->decimal('written_passing_percent', 5, 2)->nullable();
            $table
                ->boolean('completed')
                ->default(false)
                ->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->boolean('mcq_completed')->nullable();
            $table->decimal('mcq_score', 5, 2)->nullable();
            $table->integer('ls_order_id')->nullable();
            $table
                ->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();

            $table
                ->foreignId('updated_by')
                ->nullable()
                ->constrained('users', 'id')
                ->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('enrollments');
    }
}
