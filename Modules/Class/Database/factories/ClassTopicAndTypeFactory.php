<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;

class ClassTopicAndTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassTopicAndType::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'type'=> $this->faker->text(12),
            'topic'=> $this->faker->text(100)
         ];
    }
}

