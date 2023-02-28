<?php

namespace Modules\PerformanceCoachCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;

class PerformanceCoachCSATFormReasonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachCSATFormReason::class;


    public function definition(): array
    {
        return [
            'question' => $this->faker->sentence(5) . '?',
            'parent_id' => $this->faker->numberBetween(1, 10)
        ];
    }
}
