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
            ->count(30)
            ->create()
            ->each(function ($result) {
                for (
                    $i = 0;
                    $i <= $result->assignment->number_of_exercises;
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
