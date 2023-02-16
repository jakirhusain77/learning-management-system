<?php

namespace Modules\PerformanceCoach\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\PerformanceCoach\Entities\PerformanceCoachSuspendedCategory;

class PerformanceCoachSuspendedCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PerformanceCoachSuspendedCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->firstName()
        ];
    }
}
