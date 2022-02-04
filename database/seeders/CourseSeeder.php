<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $courseBatch = CourseBatch::factory()->create();
        Course::factory()
            ->count(20)
            ->create([
                'course_category_id' => $courseCategory->id,
                'default_evaluator_id' => $user->id,
                'default_written_evaluator_id' => $user->id,
                'student_coach_id' => $user->id,
                'student_writing_coach_id' => $user->id,
                'course_batch_id' => $courseBatch->id,
                'created_by' => $user->id,
                'updated_by' => $user->id
            ]);
    }
}
