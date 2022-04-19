<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;

class AssignmentCSATFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        AssignmentCSATForm::factory()
            ->count(10)
            ->create();
    }
}
