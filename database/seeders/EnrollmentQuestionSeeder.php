<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Enrollment\Entities\EnrollmentQuestion;

class EnrollmentQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EnrollmentQuestion::factory()->create([
            'question' => 'What are you doing currently?'
        ]);
        EnrollmentQuestion::factory()->create([
            'question' => 'What is your current / last annual income?'
        ]);
        EnrollmentQuestion::factory()->create([
            'question' => 'Are you working currently?'
        ]);

        EnrollmentQuestion::factory()->create([
            'question' => 'What are the educational degrees and diplomas that you hold?'
        ]);

        EnrollmentQuestion::factory()->create([
            'question' => 'Name of college/university where you obtained a degree from'
        ]);
    }
}
