<?php

namespace Modules\CourseCriteria\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseCriteria\Entities\CourseCriteria;

class CourseCriteriaFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseCriteria::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => Course::factory()->create(),
            'minimum_exercises' => $this->faker->numberBetween(10, 30),
            'each_exercises_marks' => $this->faker->numberBetween(10, 30),
            'min_attempt_exercises_percent' => $this->faker->numberBetween(
                10,
                30
            ),
            'no_writing_assignments' => $this->faker->numberBetween(10, 30),
            'writing_assignments_marks' => $this->faker->numberBetween(10, 30),
            'lms_mcq' => $this->faker->randomElement([true, false]),
            'pass_marks_needed_percent' => $this->faker->numberBetween(10, 30),
            'pass_marks_needed' => $this->faker->numberBetween(10, 30),
            'total_marks' => $this->faker->numberBetween(10, 30)
        ];
    }
}
