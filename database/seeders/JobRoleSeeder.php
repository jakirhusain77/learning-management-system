<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\JobRole\Entities\JobRole;

class JobRoleSeeder extends Seeder
{
    public function run()
    {
        JobRole::factory()->create([
            'title' => 'evaluator',
            'created_by' => 1
        ]);
        JobRole::factory()->create([
            'title' => 'mentor',
            'created_by' => 1
        ]);
        JobRole::factory()->create([
            'title' => 'freelancer',
            'created_by' => 1
        ]);
    }
}
