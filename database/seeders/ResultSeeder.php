<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Result\Entities\Result;

class ResultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Result::factory()
            ->count(100)
            ->hasResultExerciseScores([
                'serial_number' => 1
            ])
            ->hasResultExerciseScores([
                'serial_number' => 2
            ])
            ->hasResultExerciseScores([
                'serial_number' => 3
            ])
            ->hasResultExerciseScores([
                'serial_number' => 4
            ])
            ->create();
        Result::factory()
            ->count(100)
            ->hasResultExerciseScores([
                'serial_number' => 1
            ])
            ->hasResultExerciseScores([
                'serial_number' => 2
            ])
            ->hasResultExerciseScores([
                'serial_number' => 3
            ])
            ->hasResultExerciseScores([
                'serial_number' => 4
            ])
            ->create(['is_review_done' => true, 'evaluation_date' => now()]);
    }
}
