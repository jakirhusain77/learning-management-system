<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            UserSeeder::class,
            CourseBatchSeeder::class,
            CourseCategorySeeder::class,
            CourseSeeder::class,
            CourseCategoryCriteriaSeeder::class
        ]);
    }
}
