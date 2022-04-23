<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\ClassPackage;

class ClassPackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassPackage::factory()->count(10)->create();
    }
}
