<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;

class AssignmentCSATFormReasonsMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        AssignmentCSATFormReasonsMapping::factory()
            ->count(3)
            ->create();
    }
}
