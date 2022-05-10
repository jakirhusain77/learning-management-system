<?php

namespace Modules\ProjectManagement\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\ProjectManagement\Entities\Project;

class ProjectFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Project::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'status' => $this->faker->randomElement([
                Project::STATUS_ACTIVE,
                Project::STATUS_PENDING
            ]),
            'course_id' => Course::factory(),
            'batch_id' => CourseBatch::factory(),
            'kan_project_id' => $this->faker->randomNumber(),
            'kan_group_id' => $this->faker->randomNumber(),
            'created_by' => User::factory()
        ];
    }
}
