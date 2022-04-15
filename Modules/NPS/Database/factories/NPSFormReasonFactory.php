<?php
namespace Modules\NPS\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class NPSFormReasonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\NPS\Entities\NPSFormReason::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'question'  => $this->faker->sentence(5)."?",
        ];
    }
}

