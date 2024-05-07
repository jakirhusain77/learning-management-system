<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyStepFactory;

class StudentDashboardJourneyStepSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        StudentDashboardJourneyStep::factory()->count(10)->create();
    }
}
