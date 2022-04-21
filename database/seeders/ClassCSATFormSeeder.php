<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ClassCSAT\Entities\ClassCSATForm;

class ClassCSATFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassCSATForm::factory()
                    ->count(5)
                    ->create();
    }
}
