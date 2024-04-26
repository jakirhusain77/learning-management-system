<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentBookACall\Entities\Team;

class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Team::factory()->count(8)->create();
    }
}
