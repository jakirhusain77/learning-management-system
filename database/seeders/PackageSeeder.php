<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $course = Course::factory()->create();
        $course2 = Course::factory()->create();
        Package::factory()
            ->count(20)
            ->create()
            ->each(function ($package) use ($course2, $course) {
                PackageCourseMapping::factory()->create([
                    'package_id' => $package->id,
                    'course_id' => $course->id
                ]);
                PackageCourseMapping::factory()->create([
                    'package_id' => $package->id,
                    'course_id' => $course2->id
                ]);
            });
    }
}
