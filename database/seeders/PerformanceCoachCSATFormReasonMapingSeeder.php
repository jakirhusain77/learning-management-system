<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReasonMaping;

class PerformanceCoachCSATFormReasonMapingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        PerformanceCoachCSATFormReasonMaping::factory()
            ->count(3)
            ->create();
    }
}
