<?php

namespace Tests\Feature\CourseCriteria;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Tests\TestCase;

class CourseCriteriaControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatCourseCriteriaCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();

        $response = $this->post(route('course-criteria.store'), [
            'course_id' => $course->id,
            'minimum_exercises' => 6,
            'each_exercises_marks' => 6,
            'min_attempt_exercises_percent' => 6,
            'no_writing_assignments' => 6,
            'writing_assignments_marks' => 6,
            'lms_mcq' => true,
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
        Sanctum::actingAs(User::factory()->create());
        $courseCriteria = CourseCriteria::factory()->create();

        $response = $this->put(
            route('course-criteria.update', $courseCriteria->id),
            [
                'minimum_exercises' => 9,
                'each_exercises_marks' => 9,
                'min_attempt_exercises_percent' => 6,
                'no_writing_assignments' => 10,
                'writing_assignments_marks' => 6,
                'lms_mcq' => false,
                'pass_marks_needed_percent' => 6,
                'pass_marks_needed' => 6,
                'total_marks' => 6
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_criteria'));
        $this->assertEquals(
            9,
            $response->json('data.course_criteria.minimum_exercises')
        );
        $this->assertEquals(
            9,
            $response->json('data.course_criteria.each_exercises_marks')
        );
        $this->assertEquals(
            false,
            $response->json('data.course_criteria.lms_mcq')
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
        Sanctum::actingAs(User::factory()->create());
        $courseCriteria = CourseCriteria::factory()->create();

        $response = $this->put(route('course-criteria.update', 1268376), [
            'minimum_exercises' => 9,
            'each_exercises_marks' => 9,
            'min_attempt_exercises_percent' => 6,
            'no_writing_assignments' => 10,
            'writing_assignments_marks' => 6,
            'lms_mcq' => true,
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
