<?php

namespace Modules\Course\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseCategory\Entities\CourseCategory;

class CourseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Course::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'status' => $this->faker->boolean(),
            'course_name' =>
                $this->faker->firstNameMale() .
                ' ' .
                $this->faker->lastName() .
                ' ' .
                $this->faker->firstNameFemale(),
            'course_type' => $this->faker->randomElement([
                Course::SIMPLE_COURSE,
                Course::BOOTCAMP_COURSE
            ]),
            'duration_days' => $this->faker->numberBetween('10', '30'),
            'course_category_id' => CourseCategory::factory(),
            'default_evaluator_id' => ($user = User::factory()->create()),
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'student_writing_coach_id' => $user->id,
            'freelance_id' => $user->id,
            'placement_id' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id
        ];
    }
}
