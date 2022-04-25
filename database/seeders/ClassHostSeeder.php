<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\ClassHost;

class ClassHostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassHost::factory()->count(10)->create();
    }
}
