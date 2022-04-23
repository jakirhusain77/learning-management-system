<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Enrollment::factory()
            ->count(5)
            ->create(['created_at' => now()->subDays(10)]);
        Enrollment::factory()
            ->count(5)
            ->create(['created_at' => now()->subDays(5)]);
    }
}
