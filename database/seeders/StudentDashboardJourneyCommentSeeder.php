<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyComment;
use Modules\StudentDashboardManagement\Databse\factories\StudentDashboardJourneyCommentFactory;

class StudentDashboardJourneyCommentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        StudentDashboardJourneyComment::factory()->count(10)->create();
    }
}
