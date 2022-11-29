<?php

namespace Modules\Bootcamp\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Modules\Bootcamp\Entities\Bootcamp;

class BootcampDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        Bootcamp::factory(10)->create();
    }
}
