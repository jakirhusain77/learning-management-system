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
        $enrollment = Enrollment::factory()->create();
        $user = User::factory()->create();
        StudentAssignment::factory()
            ->count(10)
            ->create([
                'enrollment_id' => $enrollment,
                'created_by' => $user
            ]);
    }
}
