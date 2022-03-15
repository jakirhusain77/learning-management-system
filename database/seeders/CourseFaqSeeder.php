<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;

class CourseFaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create();
        CourseFaq::factory()
            ->forCourse()
            ->count(20)
            ->create(['created_by' => $user->id]);
    }
}
