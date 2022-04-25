<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\CourseBatch\Entities\CourseBatch;

class ClassCourseBatchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassCourseBatch::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_course_mapping_id' => ClassCourseMapping::factory(),
            'batch_id'=> CourseBatch::factory()
         ];
    }
}

