<?php

namespace Tests\Feature\CoursePlanType;

use App\Models\User;
use Database\Seeders\CoursePlanTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\CoursePlanType\Entities\CoursePlanType;
use Tests\TestCase;

class CoursePlanTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCoursePlanTypesInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(CoursePlanTypeSeeder::class);
        $response = $this->get(route('course-plan-types.index'));
        $response->assertOk();
        $response->assertJsonCount(4, 'data');
        $this->assertEquals(4, $response->json('meta.total'));
        $this->assertDatabaseCount('course_plan_types', 4);
    }

    /**
     * @test
     */
    public function itCheckThatCoursePlanTypeCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->post(route('course-plan-types.store'), [
            'name' => 'Test Name'
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_plan_type'));
        $this->assertEquals(
            'Test Name',
            $response->json('data.course_plan_type.name')
        );
        $this->assertEquals(
            'Course plan type created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCoursePlanTypeCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $coursePlanType = CoursePlanType::factory()->create();
        Sanctum::actingAs($user);
        $response = $this->put(
            route('course-plan-types.update', $coursePlanType->id),
            [
                'course_plan_type_id' => $coursePlanType->id,
                'name' => 'Updated Test Name'
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_plan_type'));
        $this->assertEquals(
            'Updated Test Name',
            $response->json('data.course_plan_type.name')
        );
        $this->assertEquals(
            'Course plan type updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCoursePlanTypeIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $coursePlanType = CoursePlanType::factory()->create();
        $response = $this->put(route('course-plan-types.update', 45678), [
            'course_plan_type_id' => $coursePlanType->id,
            'name' => 'Updated Test Name'
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Course plan type Not Found',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCoursePlanTypeIdIsNotValidItSends422Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $coursePlanType = CoursePlanType::factory()->create();
        $response = $this->put(
            route('course-plan-types.update', $coursePlanType->id),
            [
                'course_plan_type_id' => 18726312,
                'name' => 'Updated Test Name'
            ]
        );

        $response->assertStatus(422);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'The given data is invalid',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatCoursePlanTypeCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $coursePlanType = CoursePlanType::factory()->create();
        $response = $this->delete(
            route('course-plan-types.destroy', $coursePlanType->id)
        );
        $this->assertNull(
            CoursePlanType::query()
                ->where('id', $coursePlanType->id)
                ->first()
        );
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Course plan type deleted successfully',
            $response->json('message')
        );
    }
}
