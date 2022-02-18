<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\CoursePlanType\Entities\CoursePlanType;

class CoursePlanTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create();
        CoursePlanType::factory()
            ->count(4)
            ->create(['created_by' => $user->id]);
    }
}
