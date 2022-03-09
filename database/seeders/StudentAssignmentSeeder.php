<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Enrollment\Entities\Enrollment;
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
        $user = User::factory()->create();
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->count(5)
            ->create([
                'created_by' => $user,
                'created_at' => now()->subDays(10)
            ]);
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->count(5)
            ->create([
                'created_by' => $user,
                'created_at' => now()->subDays(9)
            ]);
        StudentAssignment::factory()
            ->forAssignment()
            ->forEnrollment()
            ->count(5)
            ->create([
                'created_by' => $user,
                'created_at' => now()->subDays(8)
            ]);
    }
}
