<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\AssignmentTag\Entities\AssignmentTag;

class AssignmentTagSeeder extends Seeder
{
    /**
     * @return void
     */
    public function run(): void
    {
        AssignmentTag::factory()
            ->count(20)
            ->create(['created_by' => User::factory()->create()]);
    }
}
