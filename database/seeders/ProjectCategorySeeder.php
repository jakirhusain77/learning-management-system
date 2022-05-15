<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ProjectManagement\Entities\ProjectCategory;

class ProjectCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ProjectCategory::factory()->create([
            'name' => 'Skills',
            'status' => ProjectCategory::STATUS_ACTIVE
        ]);
        ProjectCategory::factory()->create([
            'name' => 'Outreach',
            'status' => ProjectCategory::STATUS_ACTIVE
        ]);
        ProjectCategory::factory()->create([
            'name' => 'Track Record',
            'status' => ProjectCategory::STATUS_ACTIVE
        ]);
    }
}
