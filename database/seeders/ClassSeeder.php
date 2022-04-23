<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\Classes;

class ClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Classes::factory()
        ->count(10)
        ->create();
    }
}
