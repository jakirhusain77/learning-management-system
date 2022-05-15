<?php

namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;

class ClassOccurranceDateFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ClassOccurranceDate::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'occurrence_id' => $this->faker->unique()->numberBetween(900000, 999999),
            'class_start' => $this->faker->dateTimeThisYear(),
            'class_end' => $this->faker->dateTimeThisYear(),
            'uuid' => $this->faker->text(),
            'csat_link' => $this->faker->unique()->url(),
            'zoom_sync' => $this->faker->randomElement(['success', 'pending', 'failed', 'running']),
            'job_id' => $this->faker->numberBetween(100, 500),
            'manual_sync' => $this->faker->randomElement([1, 0]),
        ];
    }
}
