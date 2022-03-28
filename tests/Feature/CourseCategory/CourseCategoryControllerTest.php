<?php

namespace Tests\Feature\CourseCategory;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseCategory\Entities\CourseCategory;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCourseCategoryInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());

        CourseCategory::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('course-categories.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertDatabaseCount('course_categories', '5');
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post(route('course-categories.store'), [
            'status' => 1,
            'category_name' => 'umair',
            'minimum_exercises' => 1,
            'each_exercises_marks' => 1,
            'min_attempt_exercises_percent' => 1,
            'no_writing_assignments' => 1,
            'writing_assignments_marks' => 1,
            'lms_mcq' => 1,
            'pass_marks_needed_percent' => 1,
            'pass_marks_needed' => 1,
            'total_marks' => 1
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_category'));
        $this->assertEquals(
            'Course Category created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.minimum_exercises')
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.each_exercises_marks'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.min_attempt_exercises_percent'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.no_writing_assignments'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.writing_assignments_marks'
            )
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.lms_mcq')
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.pass_marks_needed_percent'
            )
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.pass_marks_needed')
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.total_marks')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertDatabaseCount('course_categories', 1);
        $this->assertDatabaseCount('course_category_criterias', 1);
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $courseCategory = CourseCategory::factory()->create();

        $response = $this->put(
            route('course-categories.update', $courseCategory->id),
            [
                'status' => 0,
                'category_name' => 'umair2',
                'course_category_id' => $courseCategory->id,
                'add_or_not' => 0
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_category'));
        $this->assertEquals(
            'umair2',
            $response->json('data.course_category.category_name')
        );
        $this->assertEquals(0, $response->json('data.course_category.status'));
        $this->assertEquals(
            'Course Category and Criteria updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCanBeUpdatedAndCriteriaIfExists(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $courseCategory = CourseCategory::factory()
            ->hasCriteria()
            ->create();

        $response = $this->put(
            route('course-categories.update', $courseCategory->id),
            [
                'status' => 0,
                'category_name' => 'umair2',
                'course_category_id' => $courseCategory->id,
                'minimum_exercises' => 1,
                'each_exercises_marks' => 1,
                'add_or_not' => 1,
                'min_attempt_exercises_percent' => 1,
                'no_writing_assignments' => 1,
                'writing_assignments_marks' => 1,
                'lms_mcq' => 1,
                'pass_marks_needed_percent' => 1,
                'pass_marks_needed' => 1,
                'total_marks' => 1
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_category'));
        $this->assertEquals(
            'umair2',
            $response->json('data.course_category.category_name')
        );
        $this->assertEquals(0, $response->json('data.course_category.status'));
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.minimum_exercises')
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.each_exercises_marks'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.min_attempt_exercises_percent'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.no_writing_assignments'
            )
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.writing_assignments_marks'
            )
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.lms_mcq')
        );
        $this->assertEquals(
            1,
            $response->json(
                'data.course_category.criteria.pass_marks_needed_percent'
            )
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.pass_marks_needed')
        );
        $this->assertEquals(
            1,
            $response->json('data.course_category.criteria.total_marks')
        );
        $this->assertEquals(
            'Course Category and Criteria updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseCategoryIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCategory = CourseCategory::factory()->create();

        $response = $this->put(route('course-categories.update', 1268376), [
            'status' => 0,
            'category_name' => 'ahkjsdhkaj',
            'course_category_id' => $courseCategory->id,
            'add_or_not' => 0
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Course Category Not Found',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksWhenTheCourseCategoryIsAssociatedWithCourseThenItSendsResponse422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCategory = CourseCategory::factory()
            ->hasCourses(2)
            ->create();
        $response = $this->delete(
            route('course-categories.destroy', $courseCategory->id)
        )->assertStatus(422);
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Course Category is associated with courses',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCategory = CourseCategory::factory()->create();
        $response = $this->delete(
            route('course-categories.destroy', $courseCategory->id)
        );
        $this->assertNull(
            CourseCategory::query()
                ->where('id', $courseCategory->id)
                ->first()
        );
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Course Category deleted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatOldCourseCategoryIdIsUpdatedWithNew(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseCategory = CourseCategory::factory()->create();
        $course = Course::factory()->create([
            'course_category_id' => $courseCategory->id
        ]);
        $course1 = Course::factory()->create([
            'course_category_id' => $courseCategory->id
        ]);
        $course2 = Course::factory()->create([
            'course_category_id' => $courseCategory->id
        ]);
        $newCategory = CourseCategory::factory()->create();

        $response = $this->post(route('course-categories.transfer-to-other'), [
            'current_id' => $courseCategory->id,
            'new_id' => $newCategory->id
        ]);

        $response->assertOk();

        $this->assertEquals(
            $newCategory->id,
            $course->fresh()->course_category_id
        );
        $this->assertEquals(
            $newCategory->id,
            $course1->fresh()->course_category_id
        );
        $this->assertEquals(
            $newCategory->id,
            $course2->fresh()->course_category_id
        );
        $this->assertEquals(
            'Courses updated with new course category id',
            $response->json('message')
        );
    }
}
