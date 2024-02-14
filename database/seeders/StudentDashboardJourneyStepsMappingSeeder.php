<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyStepsMappingFactory;

class StudentDashboardJourneyStepsMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        StudentDashboardJourneyStepsMapping::factory()->count(10)->create();
    }
}
