<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;

class AssignmentLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        AssignmentLog::factory()
            ->count(3)
            ->hasAssignmentLogMapping(2)
            ->create();
    }
}
