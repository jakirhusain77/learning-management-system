<?php

namespace Tests\Feature\TopicDocDetail;

use App\Models\User;
use Database\Seeders\TopicDocDetailSeeder;
use Laravel\Sanctum\Sanctum;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Entities\TopicDocDetail;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TopicDocDetailControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllTopicsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(TopicDocDetailSeeder::class);
        $response = $this->get(route('topic-doc-details.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
        $this->assertDatabaseCount('topic_doc_details', 20);
    }

    /**
     * @test
     */
    public function itCheckThatTopicDocDetailCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $topic = Topic::factory()->create();

        $response = $this->post(route('topic-doc-details.store'), [
            'topic_id' => $topic->id,
            'title' => 'Question was created for this course',
            'link' => 'https://www.google.com',
            'note' => 'Test note for this topic'
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.topic_doc_detail'));
        $this->assertEquals(
            'Topic doc detail created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatTopicDocDetailCanBeUpdated(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $topicDocDetail = TopicDocDetail::factory()->create();
        $response = $this->put(
            route('topic-doc-details.update', $topicDocDetail->id),
            [
                'title' => 'Question was created for this course',
                'link' => 'https://www.google.com',
                'note' => 'Test note for this topic'
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.topic_doc_detail'));
        $this->assertEquals(
            'Question was created for this course',
            $response->json('data.topic_doc_detail.title')
        );
        $this->assertEquals(
            'https://www.google.com',
            $response->json('data.topic_doc_detail.link')
        );
        $this->assertEquals(
            'Test note for this topic',
            $response->json('data.topic_doc_detail.note')
        );
        $this->assertEquals(
            'Topic doc detail updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheTopicDocDetailIsUpdatingAndItIsNotFoundTheResponseIs404(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $response = $this->put(route('topic-doc-details.update', 23456), [
            'title' => 'Question was created for this course',
            'link' => 'https://www.google.com',
            'note' => 'Test note for this topic'
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Topic doc detail Not Found',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatTopicDocDetailCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $topicDocDetail = TopicDocDetail::factory()->create();
        $response = $this->delete(
            route('topic-doc-details.destroy', $topicDocDetail->id)
        );
        $this->assertNull(
            TopicDocDetail::query()
                ->where('id', $topicDocDetail->id)
                ->first()
        );
        $this->assertNull($topicDocDetail->fresh());
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Topic doc detail deleted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheTopicDocDetailIsDeletingAndItIsNotFoundTheResponseIs404(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->delete(route('topic-doc-details.destroy', 123));
        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Topic doc detail Not Found',
            $response->json('message')
        );
    }
}
