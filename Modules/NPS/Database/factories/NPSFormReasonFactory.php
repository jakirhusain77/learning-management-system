<?php
namespace Modules\NPS\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\NPS\Entities\NPSFormReason;

class NPSFormReasonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = NPSFormReason::class;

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

