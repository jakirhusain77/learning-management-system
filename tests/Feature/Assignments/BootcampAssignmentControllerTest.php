<?php

namespace Tests\Feature\Assignments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Tests\TestCase;

class BootcampAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatBootcampAssignmentCanBeStored(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('bootcamp-assignment-library.store'), [
            'course_id' => $course->id,
            'assignment_type' => Assignment::TYPE_SUBJECTIVE,
            'assignment_topic' => 'Test assignment topic',
            'number_of_exercises' => 6,
            'assignment_download_file' => 'https://www.google.com',
            'plagiarism' => Assignment::PLAGIARISM_YES,
            'word_count' => 1000,
            'status' => Assignment::STATUS_ACTIVE,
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
        $this->assertNull($response->json('data.assignment.package'));
        $this->assertEquals(
            'Bootcamp Assignment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatBootcampAssignmentCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $assignment = Assignment::factory()->create(['package_id' => null]);
        Sanctum::actingAs($user);

        $response = $this->put(
            route('bootcamp-assignment-library.update', $assignment->id),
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
        $this->assertNull($response->json('data.assignment.package'));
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
            'Bootcamp Assignment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }
}
