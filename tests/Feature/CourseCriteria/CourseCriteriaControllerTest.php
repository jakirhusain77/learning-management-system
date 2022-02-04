<?php

namespace Tests\Feature\CourseCriteria;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseCriteriaControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatCourseCriteriaCanBeStored(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $courseBatch = CourseBatch::factory()->create();
        $course = Course::factory()->create([
            'course_category_id' => $courseCategory->id,
            'default_evaluator_id' => $user->id,
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'student_writing_coach_id' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'course_batch_id' => $courseBatch->id
        ]);
        Sanctum::actingAs($user);

        $response = $this->post(route('course-criteria.store'), [
            'course_id' => $course->id,
            'minimum_exercises' => 6,
            'each_exercises_marks' => 6,
            'min_attempt_exercises_percent' => 6,
            'no_writing_assignments' => 6,
            'writing_assignments_marks' => 6,
            'lms_mcq' => 6,
            'pass_marks_needed_percent' => 6,
            'pass_marks_needed' => 6,
            'total_marks' => 6
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_criteria'));
        $this->assertEquals(
            'Course Criteria created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCriteriaCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $courseCriteria = CourseCriteria::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(
            route('course-criteria.update', $courseCriteria->id),
            [
                'course_id' => $course->id,
                'minimum_exercises' => 9,
                'each_exercises_marks' => 9,
                'min_attempt_exercises_percent' => 6,
                'no_writing_assignments' => 10,
                'writing_assignments_marks' => 6,
                'lms_mcq' => 6,
                'pass_marks_needed_percent' => 6,
                'pass_marks_needed' => 6,
                'total_marks' => 6
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_criteria'));
        $this->assertEquals(
            $course->id,
            $response->json('data.course_criteria.course_id')
        );
        $this->assertEquals(
            9,
            $response->json('data.course_criteria.minimum_exercises')
        );
        $this->assertEquals(
            9,
            $response->json('data.course_criteria.each_exercises_marks')
        );
        $this->assertEquals(
            'Course Criteria updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseCriteriaIsNotFoundItSends404Response(): void
    {
        $user = User::factory()->create();
        $courseCriteria = CourseCriteria::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(route('course-criteria.update', 1268376), [
            'course_id' => $courseCriteria->course_id,
            'minimum_exercises' => 9,
            'each_exercises_marks' => 9,
            'min_attempt_exercises_percent' => 6,
            'no_writing_assignments' => 10,
            'writing_assignments_marks' => 6,
            'lms_mcq' => 6,
            'pass_marks_needed_percent' => 6,
            'pass_marks_needed' => 6,
            'total_marks' => 6
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Course Criteria Not Found',
            $response->json('message')
        );
    }
}
