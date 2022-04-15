<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\NPS\Entities\NPSFormReason;

class NPSFormReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NPSFormReason::factory()
                ->count(10)
                ->create();
    }
}
