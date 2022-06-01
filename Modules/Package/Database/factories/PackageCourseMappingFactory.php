<?php

namespace Modules\Package\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;

class PackageCourseMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PackageCourseMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'package_id' => Package::factory()->create(),
            'course_id' => Course::factory()->create()
        ];
    }
}
