<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;

class ClassExpertFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassExpert::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
           'class_id' => Classes::factory(),
           'expert_name'=> $this->faker->unique()->name(),
           'expert_email'=> $this->faker->unique()->email(),
           'linkedin'=> $this->faker->unique()->url()
        ];
    }
}

