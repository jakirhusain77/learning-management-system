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
            'id' => 1,
            'question' => 'What are your top skills?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 2,
            'question' => 'What are you doing currently?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 3,
            'question' => 'How many years of relevant work experience do you have?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 4,
            'question' => "Please select where you'd like to work from."
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 5,
            'question' => 'Which practice areas do you want to explore opportunities in?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 6,
            'question' => 'How many months have you spent doing internships, cumulatively?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 7,
            'question' => 'Tick the exams you intend to appear for in the near future.'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 8,
            'question' => 'What are the expectations you have from LawSikho during your learning journey?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 9,
            'question' => 'Do you want to earn money through freelance work during the course?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 10,
            'question' => 'What is your current / last annual income?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 11,
            'question' => 'Are you working currently?'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 12,
            'question' => 'If you intend to attempt the judiciary exam, select 3 states of top priority.'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 13,
            'question' => 'Please select the pace at which you would like to study so that our mentors can coach you accordingly.'
        ]);
        EnrollmentQuestion::factory()->create([
            'id' => 14,
            'question' => 'What are the educational degrees and diplomas that you hold?'
        ]);

        EnrollmentQuestion::factory()->create([
            'id' => 15,
            'question' => 'Name of college/university where you obtained a degree from'
        ]);

        EnrollmentQuestion::factory()->create([
            'id' => 16,
            'question' => 'Country'
        ]);

        EnrollmentQuestion::factory()->create([
            'id' => 17,
            'question' => 'State'
        ]);

    }
}
