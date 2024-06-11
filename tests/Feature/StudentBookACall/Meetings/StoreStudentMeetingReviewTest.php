<?php

namespace Tests\Feature\StudentBookACall\Meetings;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use Illuminate\Support\Facades\Http;

class StoreStudentMeetingReviewTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $review = "Varied methods to check for understanding is a critical component of your classroom teaching. Within any given lesson, you should plan for multiple methods to check students’ knowledge of content throughout your lesson to help you monitor students’ academic growth and inform you of their progress.";
    protected $meeting_id = 211;

    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to get student can submit review
     */
    public function test_student_can_submit_review()
    {
        $payload = [
            "meeting_id" => $this->meeting_id,
            "review" => $this->review
        ];
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->post('/api/student/v1/student/review', $payload);

        $response->assertStatus(200);

        $response->assertJson([
            'status' => 'success',
            'message' => 'Feedback Submitted Successfully'
        ]);
    }

    public function test_it_handles_server_error_while_creating_event()
    {
        // Mock the request payload
        $payload = [
            "meeting_id" => $this->meeting_id,
            "review" => $this->review
        ];

        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'Failed to add review'], 500)
        ]);

        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/student/v1/student/review', $payload);

        // Assert the response is a server error (500 status code)
        $response->assertStatus(500);
        $responseData = $response->json('error');
        $this->assertEquals('Failed to add review', $responseData);
    }
}
