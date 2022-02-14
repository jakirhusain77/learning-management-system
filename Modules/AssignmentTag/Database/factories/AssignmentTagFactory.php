<?php

namespace Modules\AssignmentTag\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AssignmentTag\Entities\AssignmentTag;

class AssignmentTagFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\AssignmentTag\Entities\AssignmentTag::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'type' => $this->faker->randomElement([
                AssignmentTag::TagTypeBoth,
                AssignmentTag::TagTypeWritten,
                AssignmentTag::TagTypeSubjective
            ]),
            'name' => $this->faker->name,
            'status' => $this->faker->boolean,
            'created_by' => User::factory()->create()
        ];
    }
}
