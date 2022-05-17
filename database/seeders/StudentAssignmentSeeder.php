<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->forCreator()
            ->count(5)
            ->create([
                'created_at' => now()->subDays(5)
            ]);
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->forCreator()
            ->count(5)
            ->create([
                'created_at' => now()->subDays(30)
            ]);
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->forCreator()
            ->count(5)
            ->create([
                'created_at' => now()->subDays(90)
            ]);
    }
}
