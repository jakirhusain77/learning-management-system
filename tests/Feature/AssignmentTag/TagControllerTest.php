<?php

namespace Tests\Feature\AssignmentTag;

use App\Models\User;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\AssignmentTag\Entities\Tag;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllTagsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Tag::factory()
            ->count(20)
            ->create();
        $response = $this->get(route('tags.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
        $this->assertDatabaseCount('tags', 20);
    }

    /**
     * @test
     */
    public function itSearchPackagesWithType(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Tag::factory()->create(['name' => 'Umair', 'type' => Tag::STUDENT_TAG]);
        Tag::factory()->create(['name' => 'Yasir Raza']);
        Tag::factory()->create([
            'name' => 'Umair1',
            'type' => Tag::STUDENT_TAG
        ]);
        Tag::factory()->create(['name' => 'Masir Ali']);
        $response = $this->get(
            route('tags.search', [
                'search' => 'Umair',
                'type' => Tag::STUDENT_TAG
            ])
        );
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEquals('Umair', $response->json('data.0.name'));
        $this->assertEquals('Umair1', $response->json('data.1.name'));
    }

    /**
     * @test
     */
    public function itCheckThatTagCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->post(route('tags.store'), [
            'type' => 'user',
            'name' => 'test assignment tag',
            'status' => 1
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.tag'));
        $this->assertEquals(
            'test assignment tag',
            $response->json('data.tag.name.en')
        );
        $this->assertEquals(
            'Tag is created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatTagCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->seed(TagSeeder::class);
        $assignmentTag = Tag::query()->first();
        $response = $this->put(route('tags.update', $assignmentTag->id), [
            'type' => Tag::ASSIGNMENT_TAG,
            'name' => 'test assignment tag',
            'status' => 1
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.tag'));
        $this->assertEquals(
            Tag::ASSIGNMENT_TAG,
            $response->json('data.tag.type')
        );
        $this->assertEquals(
            'test assignment tag',
            $response->json('data.tag.name.en')
        );
        $this->assertEquals(1, $response->json('data.tag.status'));
        $this->assertEquals(
            'Tag updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheTagIsNotFoundItSendsA404Response(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $response = $this->put(route('tags.update', 45678), [
            'type' => Tag::ASSIGNMENT_TAG,
            'name' => 'test assignment tag',
            'status' => 1
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Tag Not Found', $response->json('message'));
    }
}
