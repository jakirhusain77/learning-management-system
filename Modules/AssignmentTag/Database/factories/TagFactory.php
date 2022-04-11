<?php

namespace Modules\AssignmentTag\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AssignmentTag\Entities\Tag;

class TagFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Tag::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'type' => $this->faker->randomElement([
                Tag::USER_TAG,
                Tag::ASSIGNMENT_TAG,
                Tag::STUDENT_TAG
            ]),
            'name' => $this->faker->name,
            'status' => $this->faker->boolean,
            'created_by' => User::factory()
        ];
    }
}
