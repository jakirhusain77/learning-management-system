<?php

namespace Modules\Enrollment\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Entities\Student;

class EnrollmentQuestionAnswerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EnrollmentQuestionAnswer::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'user_type' => EnrollmentQuestionAnswer::TYPE_STUDENT,
            'question_id' => $this->faker->randomElement([1, 2, 3, 4, 5]),
            'answer' => [
                $this->faker->sentence(),
                $this->faker->sentence(),
                $this->faker->sentence(),
                $this->faker->sentence()
            ],
            'is_other' => $this->faker->randomElement(['Y', 'N'])
        ];
    }
}
