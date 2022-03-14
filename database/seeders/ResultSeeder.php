<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;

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
            ->create()
            ->each(function ($result) {
                for (
                    $i = 0;
                    $i <= $result->student_assignment->number_of_exercises;
                    $i++
                ) {
                    ResultExerciseScore::factory()->create([
                        'result_id' => $result->id,
                        'serial_number' => $i + 1
                    ]);
                }
            });
        Result::factory()
            ->count(100)
            ->create(['is_review_done' => true, 'evaluation_date' => now()])
            ->each(function ($result) {
                for (
                    $i = 0;
                    $i <= $result->student_assignment->number_of_exercises;
                    $i++
                ) {
                    ResultExerciseScore::factory()->create([
                        'result_id' => $result->id,
                        'serial_number' => $i + 1
                    ]);
                }
            });
    }
}
