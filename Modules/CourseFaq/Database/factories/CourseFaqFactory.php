<?php

namespace Modules\CourseFaq\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;

class CourseFaqFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseFaq::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => Course::factory()->create(),
            'question' => $this->faker->sentence,
            'answer' => $this->faker->sentence,
            'status' => CourseFaq::STATUS_ACTIVE,
            'created_by' => User::factory()->create()
        ];
    }
}
