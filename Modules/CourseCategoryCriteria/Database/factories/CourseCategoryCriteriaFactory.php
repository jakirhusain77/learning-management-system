<?php

namespace Modules\CourseCategoryCriteria\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CourseCategory\Entities\CourseCategory;

class CourseCategoryCriteriaFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'category_id' => CourseCategory::factory()->create(),
            'minimum_exercises' => $this->faker->numberBetween(10, 100),
            'each_exercises_marks' => $this->faker->numberBetween(10, 100),
            'min_attempt_exercises_percent' => $this->faker->numberBetween(
                10,
                100
            ),
            'no_writing_assignments' => $this->faker->numberBetween(10, 100),
            'writing_assignments_marks' => $this->faker->numberBetween(10, 100),
            'lms_mcq' => $this->faker->numberBetween(10, 100),
            'pass_marks_needed_percent' => $this->faker->numberBetween(10, 100),
            'pass_marks_needed' => $this->faker->numberBetween(10, 100),
            'total_marks' => $this->faker->numberBetween(10, 100)
        ];
    }
}
