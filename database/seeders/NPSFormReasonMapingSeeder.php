<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\NPS\Entities\NPSFormReasonMaping;

class NPSFormReasonMapingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NPSFormReasonMaping::factory()
                    ->count(5)
                    ->create();
    }
}
