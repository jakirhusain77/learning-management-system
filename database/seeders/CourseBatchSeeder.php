<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Course\Entities\CourseBatch;

class CourseBatchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CourseBatch::factory()
            ->count(50)
            ->create();
    }
}
