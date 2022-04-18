<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\NPS\Entities\NPSForm;

class NPSFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        NPSForm::factory()
                ->count(5)
                ->create();
    }
}
