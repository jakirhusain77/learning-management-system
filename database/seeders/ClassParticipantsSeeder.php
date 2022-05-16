<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Class\Entities\ClassParticipants;

class ClassParticipantsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ClassParticipants::factory()->count(10)->create();
    }
}
