<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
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
        Package::factory()
            ->count(200)
            ->hasCourses(10)
            ->create();
    }
}
