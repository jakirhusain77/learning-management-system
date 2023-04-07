<?php

namespace Modules\PerformanceCoach\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;

class PerformanceCoachRangeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachRange::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'range_time' => $this->faker->unique()->time('H:00:00')
        ];
    }
}
