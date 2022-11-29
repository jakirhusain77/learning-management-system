<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBootcampBooksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('bootcamp_books', static function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('book_id')
                ->constrained('books')
                ->cascadeOnDelete();
            $table
                ->foreignId('bootcamp_id')
                ->constrained('bootcamps')
                ->cascadeOnDelete();
            $table
                ->date('delivery_start_date')
                ->nullable()
                ->default('2022-01-01');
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
        Schema::dropIfExists('bootcamp_books');
    }
}
