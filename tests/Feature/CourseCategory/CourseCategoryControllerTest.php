<?php

namespace Tests\Feature\CourseCategory;

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Modules\CourseCategory\Entities\CourseCategory;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCourseCategoryInPaginateWay()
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
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('course-categories.store'), [
            'status' => 1,
            'category_name' => 'uamir'
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_category'));
        $this->assertEquals(
            'Course Category created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCategoryCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $courseBatch = $this->post(route('course-categories.store'), [
            'status' => 1,
            'category_name' => 'uamir'
        ]);

        $response = $this->put(
            route(
                'course-categories.update',
                $courseBatch->json('data.course_category.id')
            ),
            [
                'status' => 0,
                'category_name' => 'uamir2'
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_category'));
        $this->assertEquals(
            'uamir2',
            $response->json('data.course_category.category_name')
        );
        $this->assertEquals(0, $response->json('data.course_category.status'));
        $this->assertEquals(
            'Course Category updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseCategoryIsNotFoundItSendsA404Response()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(route('course-categories.update', 1268376), [
            'status' => 0,
            'category_name' => 'ahkjsdhkaj'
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
    public function itChecksThatCourseCategoryCanBeDeleted()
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
}
