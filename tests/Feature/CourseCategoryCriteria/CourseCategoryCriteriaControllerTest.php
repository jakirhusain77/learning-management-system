<?php

namespace Tests\Feature\CourseCategoryCriteria;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseCategoryCriteriaControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCriteriaCanBeStored(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('course-category-criteria.store'), [
            'category_id' => $courseCategory->id,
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
        $this->assertNotNull($response->json('data.course_category_criteria'));
        $this->assertEquals(
            'Course Category Criteria created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCriteriaCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $courseCategoryCriteria = CourseCategoryCriteria::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(
            route(
                'course-category-criteria.update',
                $courseCategoryCriteria->id
            ),
            [
                'category_id' => $courseCategory->id,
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
        $this->assertNotNull($response->json('data.course_category_criteria'));
        $this->assertEquals(
            $courseCategory->id,
            $response->json('data.course_category_criteria.category_id')
        );
        $this->assertEquals(
            9,
            $response->json('data.course_category_criteria.minimum_exercises')
        );
        $this->assertEquals(
            9,
            $response->json(
                'data.course_category_criteria.each_exercises_marks'
            )
        );
        $this->assertEquals(
            'Course Category Criteria updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseCategoryCriteriaIsNotFoundItSends404Response(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(
            route('course-category-criteria.update', 1268376),
            [
                'category_id' => $courseCategory->id,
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

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Course Category Criteria Not Found',
            $response->json('message')
        );
    }
}
