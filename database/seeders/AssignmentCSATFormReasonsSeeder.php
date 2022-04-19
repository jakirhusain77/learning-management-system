<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;

class AssignmentCSATFormReasonsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        AssignmentCSATFormReasons::factory()->create([
            'question' => 'What was the issue with the assignment?',
            'parent_id' => null
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'Assignment is too basic',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'Assignment is too vague',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Assignment appears irrelevant to the purpose of the course',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'Assignment is only theoretical',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'How to solve the exercise is not explained in class',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Reference material does not explain how to solve the exercise',
            'parent_id' => 1
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'What would it take for us to make this into a Very Satisfied?',
            'parent_id' => null
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Connect the exercise to my career outcomes in my career',
            'parent_id' => 8
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Provide more clarity on solving assignments in class',
            'parent_id' => 8
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Ensure reference materials provide adequate guidance to solve assignments',
            'parent_id' => 8
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'Give me a more difficult exercise',
            'parent_id' => 8
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'Give me more exercises to practice',
            'parent_id' => 8
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'What did you like in particular about the assignment?',
            'parent_id' => null
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'Assignment made me learn something new and worthwhile',
            'parent_id' => 14
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' =>
                'I enjoyed reading the study materials to solve the assignment',
            'parent_id' => 14
        ]);

        AssignmentCSATFormReasons::factory()->create([
            'question' => 'I found it very relevant to real life',
            'parent_id' => 14
        ]);
    }
}
