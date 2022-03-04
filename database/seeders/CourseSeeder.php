<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCriteria\Entities\CourseCriteria;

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
        Course::factory()
            ->count(20)
            ->hasCriteria(10)
            ->hasFaqs(10)
            ->hasEnrollments(10)
            ->hasAssignments(10)
            ->create([
                'course_category_id' => $courseCategory->id,
                'default_evaluator_id' => $user->id,
                'default_written_evaluator_id' => $user->id,
                'student_coach_id' => $user->id,
                'student_writing_coach_id' => $user->id,
                'freelance_id' => $user->id,
                'placement_id' => $user->id,
                'created_by' => $user->id,
                'updated_by' => $user->id
            ])
            ->each(static function ($course) use ($user) {
                CourseEvaluatorMapping::factory()->create([
                    'course_id' => $course->id,
                    'evaluator_id' => $user->id
                ]);

                CourseMentorMapping::factory()->create([
                    'course_id' => $course->id,
                    'mentor_id' => $user->id
                ]);
            });
    }
}
