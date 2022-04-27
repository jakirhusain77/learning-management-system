<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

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
            ->hasEnrollmentQuestionAnswers(2)
            ->count(3)
            ->create(['enrollment_form_filled_at' => now()->subDays(5)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(4)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(3)]);
        Student::factory()
            ->hasEnrollmentQuestionAnswers(2)
            ->count(2)
            ->create(['enrollment_form_filled_at' => now()->subDays(2)]);

        Student::factory()
            ->has(
                Enrollment::factory([
                    'bootcamp_id' => null,
                    'bootcamp_name' => null,
                    'package_id' => null
                ])
                    ->count(2)
                    ->has(StudentAssignment::factory()->count(2))
            )
            ->has(
                Enrollment::factory([
                    'package_id' => null
                ])
                    ->count(2)
                    ->has(StudentAssignment::factory()->count(2))
            )
            ->has(
                Enrollment::factory([
                    'batch_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null
                ])
                    ->count(2)
                    ->has(StudentAssignment::factory()->count(2))
            )
            ->create();
    }
}
