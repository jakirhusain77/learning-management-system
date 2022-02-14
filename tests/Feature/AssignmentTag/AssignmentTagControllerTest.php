<?php

namespace Tests\Feature\AssignmentTag;

use App\Models\User;
use Database\Seeders\AssignmentTagSeeder;
use Laravel\Sanctum\Sanctum;
use Modules\AssignmentTag\Entities\AssignmentTag;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssignmentTagControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllAssignmentTagsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(AssignmentTagSeeder::class);
        $response = $this->get(route('assignment-tags.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
        $this->assertDatabaseCount('assignment_tags', 20);
    }

    /**
     * @test
     */
    public function itCheckThatAssignmentTagCanBeStored()
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post(route('assignment-tags.store'), [
            'type' => 'subjective',
            'name' => 'test assignment tag',
            'status' => 1
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.assignment_tag'));
        $this->assertEquals(
            'Assignment Tag is created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatAssignmentTagCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seed(AssignmentTagSeeder::class);
        $assignmentTag = AssignmentTag::query()->first();
        $response = $this->put(
            route('assignment-tags.update', $assignmentTag->id),
            [
                'type' => 'subjective',
                'name' => 'test assignment tag',
                'status' => 1
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.assignment_tag'));
        $this->assertEquals(
            'subjective',
            $response->json('data.assignment_tag.type')
        );
        $this->assertEquals(
            'test assignment tag',
            $response->json('data.assignment_tag.name')
        );
        $this->assertEquals(1, $response->json('data.assignment_tag.status'));
        $this->assertEquals(
            'Assignment Tag updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheAssignmentTagIsNotFoundItSendsA404Response(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $response = $this->put(route('assignment-tags.update', 45678), [
            'type' => 'subjective',
            'name' => 'test assignment tag',
            'status' => 1
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Assignment Tag Not Found',
            $response->json('message')
        );
    }
}
