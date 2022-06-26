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
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Free Materials'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Standard'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Master Access'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Basic'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Premium'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Early Bird'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Book now'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Scholarship'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Monthly'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Residents'])
            ->create();
        CoursePlanType::factory(['created_by' => 1 ,'name' => 'Non-Residents'])
            ->create();
    }
}
