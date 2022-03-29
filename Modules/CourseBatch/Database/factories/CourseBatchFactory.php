<?php

namespace Modules\CourseBatch\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CourseBatch\Entities\CourseBatch;

class CourseBatchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseBatch::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'status' => $this->faker->boolean(),
            'start_date' => $this->faker->date('Y-m-d'),
            'date_of_compilation' => $this->faker->date(),
            'batch_date' =>
                $this->faker->monthName .
                '-' .
                $this->faker->numberBetween(2000, 100000000),
            'added_by' => User::factory()
        ];
    }
}
