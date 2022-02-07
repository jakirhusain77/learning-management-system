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
        $course = Course::factory()->create();
        $user = User::factory()->create();
        CourseFaq::factory()
            ->count(20)
            ->create(['course_id' => $course->id, 'created_by' => $user->id]);
    }
}
