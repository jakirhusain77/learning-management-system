<?php

namespace Modules\PerformanceCoach\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;

class PerformanceCoachSlotFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachSlot::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'start_time' => $this->faker->unique()->time('H:i'),
            'end_time' => $this->faker->unique()->time('H:i')
        ];
    }
}
