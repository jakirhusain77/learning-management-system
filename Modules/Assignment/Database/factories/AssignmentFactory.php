<?php

namespace Modules\Assignment\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Topic\Entities\Topic;

class AssignmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Assignment\Entities\Assignment::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => ($course = Course::factory()->create()),
            'topic_id' => Topic::factory(),
            'assignment_code' => 'AL-' . $course->id,
            'assignment_download_file' => $this->faker->imageUrl(),
            'assignment_type' => $this->faker->numberBetween(0, 2),
            'plagiarism' => $this->faker->boolean(),
            'word_count' => $this->faker->numberBetween(500, 3400),
            'ref_assignment_no' => $this->faker->numberBetween(10, 200),
            'status' => $this->faker->boolean,
            'package_id' => Package::factory(),
            'created_by' => User::factory()
        ];
    }
}
