<?php

namespace Modules\Enrollment\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Enrollment\Entities\EnrollmentQuestion;

class EnrollmentQuestionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EnrollmentQuestion::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            // 'category_type' => ENrollmentQuestion::ENROLLMENT_TYPE,
            'question' => $this->faker->unique()->sentence()
        ];
    }
}
