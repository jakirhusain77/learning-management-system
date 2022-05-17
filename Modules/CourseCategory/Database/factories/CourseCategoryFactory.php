<?php

namespace Modules\CourseCategory\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CourseCategory\Entities\CourseCategory;

class CourseCategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CourseCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'category_name' =>
                $this->faker->firstNameMale() .
                ' ' .
                $this->faker->lastName() .
                ' ' .
                $this->faker->firstNameFemale(),
            'status' => $this->faker->boolean(),
            'created_by' => User::factory()
        ];
    }
}
