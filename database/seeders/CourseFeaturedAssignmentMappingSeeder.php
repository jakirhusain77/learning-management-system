<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;

class CourseFeaturedAssignmentMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CourseFeaturedAssignmentMapping::factory()->count(10)->create();
    }
}
