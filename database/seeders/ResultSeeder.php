<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Result\Entities\Result;

class ResultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Result::factory()
            ->count(30)
            ->create();
    }
}
