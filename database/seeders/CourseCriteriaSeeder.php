<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CourseCriteria\Entities\CourseCriteria;

class CourseCriteriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CourseCriteria::factory()
            ->forCourse()
            ->create();
    }
}
