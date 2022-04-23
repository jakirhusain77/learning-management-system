<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;

class EvaluatorCSATFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EvaluatorCSATForm::factory()
                    ->count(5)
                    ->create();
    }
}
