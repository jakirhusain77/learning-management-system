<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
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
            ->create(['created_at' => now()->subDays(30)]);
        Enrollment::factory()
            ->count(5)
            ->create(['created_at' => now()->subDays(90)]);
        Enrollment::factory()
            ->count(5)
            ->create(['created_at' => now()->subDays(5)]);
    }
}
