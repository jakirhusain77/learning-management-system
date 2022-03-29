<?php

namespace Tests\Feature\CourseBatch;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\CourseBatch\Entities\CourseBatch;
use Tests\TestCase;

class CourseBatchesControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCourseBatchesInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());

        CourseBatch::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('course-batches.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertDatabaseCount('course_batches', '5');
    }

    /**
     * @test
     */
    public function itChecksThatCourseBatchCanBeStored(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('course-batches.store'), [
            'status' => 1,
            'batch_date' => 'JAN-2020'
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_batch'));
        $this->assertEquals(
            'Course batch created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseBatchCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $courseBatch = CourseBatch::factory()->create();

        $response = $this->put(
            route('course-batches.update', $courseBatch->id),
            [
                'batch_id' => $courseBatch->id,
                'status' => 0,
                'batch_date' => '2022-01-20'
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_batch'));
        $this->assertEquals(
            '2022-01-20',
            $response->json('data.course_batch.batch_date')
        );
        $this->assertEquals(0, $response->json('data.course_batch.status'));
        $this->assertEquals(
            'Course batch updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseBatchIsNotFoundItSendsA404Response(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $courseBatch = CourseBatch::factory()->create();

        $response = $this->put(route('course-batches.update', 3456789), [
            'batch_id' => $courseBatch->id,
            'status' => 0,
            'batch_date' => 'FEB-2020'
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Course Batch Not Found',
            $response->json('message')
        );
    }
}
