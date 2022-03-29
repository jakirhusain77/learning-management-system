<?php

namespace Modules\Result\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;

class ResultExerciseScoreFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ResultExerciseScore::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'result_id' => Result::factory(),
            'serial_number' => $this->faker->numberBetween(1, 10),
            'obtain_marks' => $this->faker->numberBetween(1, 10)
        ];
    }
}
