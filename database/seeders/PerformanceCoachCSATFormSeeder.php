<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;

class PerformanceCoachCSATFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        PerformanceCoachCSATForm::factory()
            ->count(3)
            ->create();
    }
}
