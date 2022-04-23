<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;

class EvaluatorCSATFormReasonMapingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EvaluatorCSATFormReasonMaping::factory()
                                ->count(5)
                                ->create();
    }
}
