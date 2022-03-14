<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;

class CourseCategoryCriteriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CourseCategoryCriteria::factory()
            ->forCategory()
            ->count(50)
            ->create();
    }
}
