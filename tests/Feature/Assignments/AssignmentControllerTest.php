<?php

namespace Tests\Feature\Assignments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Tests\TestCase;

class AssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllAssignmentsOfCourseInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Assignment::factory()
            ->count(10)
            ->create();
        $response = $this->get(route('assignments.index'));
        $response->assertOk();
        $response->assertJsonCount(10, 'data');
        $this->assertEquals(10, $response->json('meta.total'));
        $this->assertDatabaseCount('assignments', 10);
    }

    /**
     * @test
     */
    public function itChecksThatAssignmentCanBeStored(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('assignments.store'), [
            'course_id' => $course->id,
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
            'package_id' => $package->id,
            'topic_content' => [
                [
                    'title' => 'Test title for topic',
                    'link' => 'https://www.google.com',
                    'note' => 'Test note for the topic'
                ]
            ]
        ]);
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.assignment'));
        $this->assertEquals(
            'Assignment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatAssignmentCanBeStoredAndTagsCanBeAttached(): void
    {
        $user = User::factory()->create();
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('assignments.store'), [
            'course_id' => $course->id,
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
            'package_id' => $package->id,
            'topic_content' => [
                [
                    'title' => 'Test title for topic',
                    'link' => 'https://www.google.com',
                    'note' => 'Test note for the topic'
                ]
            ],
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.assignment'));
        $response->assertJsonCount(3, 'data.assignment.tags');
        $this->assertEquals(
            'Assignment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatAssignmentCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $assignment = Assignment::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(route('assignments.update', $assignment->id), [
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
            'topic_content' => [
                [
                    'title' => 'Test title for topic 2',
                    'link' => 'https://www.google.com/2',
                    'note' => 'Test note for the topic 24'
                ],
                [
                    'title' => 'Test title for topic 3',
                    'link' => 'https://www.google.com/3',
                    'note' => 'Test note for the topic 3'
                ]
            ]
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.assignment'));
        $this->assertEquals(
            Assignment::TYPE_SUBJECTIVE,
            $response->json('data.assignment.assignment_type')
        );
        $this->assertEquals(
            Assignment::STATUS_ACTIVE,
            $response->json('data.assignment.status')
        );
        $response->assertJsonCount(2, 'data.assignment.topic.doc_details');
        $this->assertEquals(
            'Assignment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatAssignmentCanBeUpdatedAndTagsCanBeSynced(): void
    {
        $user = User::factory()->create();
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        $assignment = Assignment::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(route('assignments.update', $assignment->id), [
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
            'topic_content' => [
                [
                    'title' => 'Test title for topic 2',
                    'link' => 'https://www.google.com/2',
                    'note' => 'Test note for the topic 24'
                ],
                [
                    'title' => 'Test title for topic 3',
                    'link' => 'https://www.google.com/3',
                    'note' => 'Test note for the topic 3'
                ]
            ],
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.assignment'));
        $this->assertEquals(
            Assignment::TYPE_SUBJECTIVE,
            $response->json('data.assignment.assignment_type')
        );
        $this->assertEquals(
            Assignment::STATUS_ACTIVE,
            $response->json('data.assignment.status')
        );
        $response->assertJsonCount(2, 'data.assignment.topic.doc_details');
        $response->assertJsonCount(3, 'data.assignment.tags');
        $this->assertEquals(
            'Assignment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheAssignmentIsNotFoundItSends404Response(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->put(route('assignments.update', 345678), [
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
            'topic_content' => [
                [
                    'title' => 'Test title for topic 2',
                    'link' => 'https://www.google.com/2',
                    'note' => 'Test note for the topic 24'
                ],
                [
                    'title' => 'Test title for topic 3',
                    'link' => 'https://www.google.com/3',
                    'note' => 'Test note for the topic 3'
                ]
            ]
        ]);
        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Assignment Not Found', $response->json('message'));
    }
}
