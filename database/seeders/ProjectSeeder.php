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
            ->count(5)
            ->create();
    }
}
