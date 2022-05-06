<?php

namespace Tests\Feature\CourseCriteria;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Tests\TestCase;

class BootcampCourseCriteriaControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatBootcampCourseCriteriaCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();

        $response = $this->post(route('bootcamp-course-criteria.store'), [
            'course_id' => $course->id,
            'no_writing_assignments' => 6,
            'writing_assignments_marks' => 6,
            'pass_marks_needed_percent' => 6,
            'pass_marks_needed' => 6,
            'total_marks' => 6
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_criteria'));
        $this->assertEquals(
            'Bootcamp Course Criteria created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatBootcampCourseCriteriaCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCriteria = CourseCriteria::factory()->create([
            'minimum_exercises' => null,
            'each_exercises_marks' => null,
            'min_attempt_exercises_percent' => null,
            'lms_mcq' => false
        ]);

        $response = $this->put(
            route('bootcamp-course-criteria.update', $courseCriteria->id),
            [
                'no_writing_assignments' => 10,
                'writing_assignments_marks' => 6,
                'pass_marks_needed_percent' => 6,
                'pass_marks_needed' => 6,
                'total_marks' => 6
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_criteria'));
        $this->assertEquals(
            10,
            $response->json('data.course_criteria.no_writing_assignments')
        );
        $this->assertEquals(
            6,
            $response->json('data.course_criteria.writing_assignments_marks')
        );
        $this->assertEquals(
            6,
            $response->json('data.course_criteria.pass_marks_needed_percent')
        );
        $this->assertEquals(
            6,
            $response->json('data.course_criteria.pass_marks_needed')
        );
        $this->assertEquals(
            6,
            $response->json('data.course_criteria.total_marks')
        );
        $this->assertEquals(
            null,
            $response->json('data.course_criteria.minimum_exercises')
        );
        $this->assertEquals(
            null,
            $response->json('data.course_criteria.each_exercises_marks')
        );
        $this->assertEquals(
            false,
            $response->json('data.course_criteria.lms_mcq')
        );
        $this->assertEquals(
            'Bootcamp Course Criteria updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheBootcampCourseCriteriaIsNotFoundItSends404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCriteria = CourseCriteria::factory()->create();

        $response = $this->put(
            route('bootcamp-course-criteria.update', 1268376),
            [
                'no_writing_assignments' => 10,
                'writing_assignments_marks' => 6,
                'pass_marks_needed_percent' => 6,
                'pass_marks_needed' => 6,
                'total_marks' => 6
            ]
        );

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Bootcamp Course Criteria Not Found',
            $response->json('message')
        );
    }
}
