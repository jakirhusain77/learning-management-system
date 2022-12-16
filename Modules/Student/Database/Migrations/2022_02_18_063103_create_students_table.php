<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStudentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('reg_code')->unique();
            $table->string('full_name')->index();
            $table
                ->string('email')
                ->unique()
                ->index();
            $table->string('phone');
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('father_name')->nullable();
            $table->string('address')->nullable();
            $table->string('pin_code')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->text('linked_in_link')->nullable();
            $table->string('cv_title')->nullable();
            $table->string('id_image')->nullable();
            $table->string('image')->nullable();
            $table->string('password');
            $table->tinyInteger('status')->index();
            $table->integer('kanboard_id')->nullable();
            $table->unsignedBigInteger('lms_id')->nullable();
            $table->unsignedBigInteger('forum_id')->nullable();
            $table->string('forum_pass')->nullable();
            $table->string('forum_access_token')->nullable();
            $table->string('what_are_you_doing_currently')->nullable();
            $table->timestamp('forum_token_time')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login')->nullable();
            $table
                ->string('tmp_verification_token')
                ->unique()
                ->nullable();
            $table->timestamp('tmp_verification_token_expire_at')->nullable();
            $table->string('verification_otp')->nullable();
            $table->timestamp('enrollment_form_filled_at')->nullable();
            $table->rememberToken();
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
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('students');
    }
}
