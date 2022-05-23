<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;

class StudentAssignmentVideoMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        StudentAssignmentVideoMapping::factory()
        ->count(20)
        ->create();
    }
}
