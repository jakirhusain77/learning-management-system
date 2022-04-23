<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\ClassExpert;

class ClassExpertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassExpert::factory()
        ->count(10)
        ->create();
    }
}
