<?php

namespace Modules\ProjectManagement\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectMentor;

class ProjectMentorFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProjectMentor::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'project_id' => Project::factory(),
            'mentor_id' => User::factory()
        ];
    }
}
