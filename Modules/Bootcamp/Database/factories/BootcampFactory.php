<?php

namespace Modules\Bootcamp\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Bootcamp\Entities\Bootcamp;

class BootcampFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Bootcamp::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name()
        ];
    }
}
