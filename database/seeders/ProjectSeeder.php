<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ProjectManagement\Entities\Project;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Project::factory()
            ->hasMentors(3)
            ->count(5)
            ->create();
    }
}
