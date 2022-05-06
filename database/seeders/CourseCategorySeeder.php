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
            ->hasCriteria()
            ->create(['category_name' => 'Bootcamp']);

        CourseCategory::factory()
            ->hasCriteria()
            ->count(3)
            ->create();
    }
}
