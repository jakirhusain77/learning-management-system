<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CourseCategory\Entities\CourseCategory;

class CourseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CourseCategory::factory()
            ->count(50)
            ->create();
    }
}
