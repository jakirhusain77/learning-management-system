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
            ->count(3)
            ->create(['enrollment_form_filled_at' => now()->subDays(5)]);
        Student::factory()
            ->forCreator()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(4)]);
        Student::factory()
            ->forCreator()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(3)]);
        Student::factory()
            ->forCreator()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(2)]);
    }
}
