<?php

namespace Modules\Course\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Course\Entities\Course::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'status' => $this->faker->boolean(),
            'course_name' => $this->faker->firstNameMale,
            'duration_days' => $this->faker->numberBetween('10', '30'),
            'course_category_id' => 1,
            'default_evaluator_id' => 1,
            'default_written_evaluator_id' => 1,
            'student_coach_id' => 1,
            'student_writing_coach_id' => 1,
            'course_batch_id' => 1,
            'created_by' => 1,
            'updated_by' => 1
        ];
    }
}
