<?php
namespace Modules\ClassCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;

class ClassCSATFormReasonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ClassCSATFormReason::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'question'      => $this->faker->sentence(5)."?",
            'parent_id'     => $this->faker->numberBetween(1,10),
        ];
    }
}

