<?php

namespace Modules\Course\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;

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
            'course_category_id' => CourseCategory::factory()->create(),
            'default_evaluator_id' => ($user = User::factory()->create()),
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'student_writing_coach_id' => $user->id,
            'course_batch_id' => CourseBatch::factory()->create(),
            'created_by' => $user->id,
            'updated_by' => $user->id
        ];
    }
}
