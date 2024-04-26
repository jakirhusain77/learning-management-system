<?php

namespace Modules\StudentBookACall\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TeamFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\StudentBookACall\Entities\Team::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title' => $this->faker->randomElement(['Course and Academic', 'Test Prep', 'Operation and Technical', 'Freelance Support', 'Escalation and Feedback', 'Writing Assignments', 'Team Members with Listing option ??', 'Tech Team']),
            'type' => $this->faker->randomElement(['Course', 'Internal_link', 'external_link']),
            'subject_id' => $this->faker->randomNumber(),
            'subject_type' => $this->faker->randomElement(['BookCallUserEvent', 'User', 'CourseCategory']),
        ];
    }
}
