<?php
namespace Modules\AssignmentCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;

class AssignmentCSATFormReasonsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssignmentCSATFormReasons::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'question' => $this->faker->unique()->sentence(),
            'parent_id' => $this->faker->randomElement([1,8,14])
        ];
    }
}

