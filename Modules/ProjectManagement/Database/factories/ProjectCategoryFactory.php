<?php

namespace Modules\ProjectManagement\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\ProjectManagement\Entities\ProjectCategory;

class ProjectCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProjectCategory::class;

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
                ProjectCategory::STATUS_ACTIVE,
                ProjectCategory::STATUS_PENDING
            ])
        ];
    }
}
