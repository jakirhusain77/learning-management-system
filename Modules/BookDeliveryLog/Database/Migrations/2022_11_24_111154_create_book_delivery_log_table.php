<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;

class CreateBookDeliveryLogTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('book_delivery_log', static function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('enrollment_id')
                ->nullable()
                ->constrained('enrollments', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('book_id')
                ->nullable()
                ->constrained('books', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('bootcamp_id')
                ->nullable()
                ->constrained('bootcamps', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('student_id')
                ->nullable()
                ->constrained('students', 'id')
                ->cascadeOnDelete();
            $table
                ->foreignId('course_id')
                ->nullable()
                ->constrained('courses', 'id')
                ->cascadeOnDelete();
            $table->string('student_code')->nullable();
            $table->string('student_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('student_email')->nullable();
            $table->string('course_type')->nullable();
            $table->string('batch')->nullable();
            $table->string('course_or_bootcamp_name')->nullable();
            $table->string('sku')->nullable();
            $table->string('book_name')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('pin_code')->nullable();
            $table->integer('is_sent')->default(BookDeliveryLog::NOT_SENT);
            $table->date('sent_on')->nullable();
            $table
                ->integer('is_deliverable')
                ->default(BookDeliveryLog::NOT_DELIVERABLE);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('book_delivery_log');
    }
}
