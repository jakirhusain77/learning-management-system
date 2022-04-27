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
    public function itListsAllAssignmentsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Assignment::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('assignment-library.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
        $this->assertDatabaseCount('assignments', 5);
    }

    /**
     * @test
     */
    public function itListsAllAssignmentsInPaginateWayWithSearch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Assignment::factory()->create(['assignment_code' => 'AL-10']);
        Assignment::factory()->create(['assignment_code' => 'AL-101']);
        Assignment::factory()->create(['assignment_code' => 'AL-102']);
        Assignment::factory()->create(['assignment_code' => 'AL-103']);

        $response = $this->get(
            route('assignment-library.index', ['search' => 'AL-101'])
        );
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals(1, $response->json('meta.total'));
        $this->assertDatabaseCount('assignments', 4);
    }

    /**
     * @test
     */
    public function itListsAllCourseAssignmentsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        Assignment::factory()
            ->count(5)
            ->create(['course_id' => $course->id]);
        Assignment::factory()
            ->count(5)
            ->create();
        $response = $this->get(
            route('assignment-library.index', ['course_id' => $course->id])
        );
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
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

        $response = $this->post(route('assignment-library.store'), [
            'course_id' => $course->id,
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'number_of_exercises' => 6,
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

        $response = $this->post(route('assignment-library.store'), [
            'course_id' => $course->id,
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'number_of_exercises' => 6,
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
        $this->assertEquals(
            6,
            $response->json('data.assignment.number_of_exercises')
        );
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

        $response = $this->put(
            route('assignment-library.update', $assignment->id),
            [
                'assignment_type' => Assignment::TYPE_SUBJECTIVE,
                'assignment_topic' => 'Test assignment topic',
                'assignment_download_file' => 'https://www.google.com',
                'number_of_exercises' => 6,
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
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.assignment'));
        $this->assertEquals(
            'Subjective',
            $response->json('data.assignment.assignment_type')
        );
        $this->assertEquals(
            Assignment::STATUS_ACTIVE,
            $response->json('data.assignment.status')
        );
        $this->assertEquals(
            6,
            $response->json('data.assignment.number_of_exercises')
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

        $response = $this->put(
            route('assignment-library.update', $assignment->id),
            [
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
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.assignment'));
        $this->assertEquals(
            'Subjective',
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
        Sanctum::actingAs(User::factory()->create());

        $response = $this->put(route('assignment-library.update', 345678));
        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatMultipleAssignmentCanBeDeactivated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assignment = Assignment::factory()->create();
        $assignment1 = Assignment::factory()->create();
        $response = $this->delete(route('assignment-library.delete-multiple'), [
            'ids' => [$assignment->id, $assignment1->id]
        ]);
        $this->assertEquals(
            Assignment::STATUS_DEACTIVE,
            $assignment->fresh()->status
        );
        $this->assertEquals(
            Assignment::STATUS_DEACTIVE,
            $assignment1->fresh()->status
        );
        $this->assertEquals(
            'Assignments deleted successfully',
            $response->json('message')
        );
    }

     /**
     * @test
     */
    public function itChecksAssignmentCountIsWork(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assignment = Assignment::factory()->create();
        $assignment1 = Assignment::factory()->create();
        $response = $this->get(route('assignment-library.count'));
        
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        
    }
}
