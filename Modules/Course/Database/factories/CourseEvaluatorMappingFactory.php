<?php

namespace Modules\Course\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;

class CourseEvaluatorMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseEvaluatorMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => Course::factory()->create(),
            'evaluator_id' => User::factory()->create()
        ];
    }
}
