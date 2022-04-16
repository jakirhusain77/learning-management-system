<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Student\Entities\Student;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Student::factory()
            ->forCreator()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(10)
            ->create();
    }
}
