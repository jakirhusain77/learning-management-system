<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;

class ClassHostFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassHost::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'host_name'=> $this->faker->unique()->name(),
            'host_email'=> $this->faker->unique()->email(),
            'linkedin'=> $this->faker->unique()->url()
         ];
    }
}

