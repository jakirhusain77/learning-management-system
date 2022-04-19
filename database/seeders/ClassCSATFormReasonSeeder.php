<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;

class ClassCSATFormReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassCSATFormReason::factory()
                            ->count(5)
                            ->create();
    }
}
