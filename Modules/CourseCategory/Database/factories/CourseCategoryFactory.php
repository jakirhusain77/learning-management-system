<?php

namespace Modules\CourseCategory\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\CourseCategory\Entities\CourseCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [

            'category_name' => $this->faker->name,
            'status' => $this->faker->boolean(),
            'created_by' => User::query()->first()->id
        ];
    }
}
