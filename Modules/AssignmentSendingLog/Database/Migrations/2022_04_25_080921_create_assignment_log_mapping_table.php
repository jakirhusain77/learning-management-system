<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;

class CreateAssignmentLogMappingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('assignment_log_mapping', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('assignment_log_id')
                ->nullable()
                ->constrained('assignment_log','id')
                ->cascadeOnDelete();
            $table
                ->foreignId('assignment_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table
                ->foreignId('enrollment_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->string('student_name')->nullable();
            $table->string('student_email')->nullable();
            $table
                ->foreignId('student_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->string('assignment_code')->nullable();
            $table->tinyInteger('assignment_type')->nullable();
            $table->string('sent_status')->nullable()->default(AssignmentLog::NOT_SENT);            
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
        Schema::dropIfExists('assignment_log_mapping');
    }
}
