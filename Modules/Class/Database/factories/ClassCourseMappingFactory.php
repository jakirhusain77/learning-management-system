<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;
use Modules\Course\Entities\Course;

class ClassCourseMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassCourseMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'course_id'=> Course::factory()
         ];
    }
}

