<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Assignment\Entities\Assignment;

class AssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Assignment::factory()
            ->hasStudentAssignments(10)
            ->hasTags(4, ['type' => 'assignment'])
            ->count(10)
            ->create();
    }
}
