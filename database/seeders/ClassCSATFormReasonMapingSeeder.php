<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;

class ClassCSATFormReasonMapingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassCSATFormReasonMaping::factory()
                                ->count(5)
                                ->create();
    }
}
