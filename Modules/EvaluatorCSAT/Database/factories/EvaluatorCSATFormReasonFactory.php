<?php
namespace Modules\EvaluatorCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;

class EvaluatorCSATFormReasonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EvaluatorCSATFormReason::class;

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

