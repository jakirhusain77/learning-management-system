<?php

namespace Tests\Feature\StudentBookACall\Instructors;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;

class InstructorAddReviewTest extends BaseAuthenticationTest
{
    protected $header;
    protected $review = "understanding is a critical component of your classroom teaching. Within any given lesson, you should plan for multiple methods to check students’ knowledge of content throughout your lesson to help you monitor students’ academic growth and inform you of their progress.";
    protected $meeting_id = 97;

    protected function setUp(): void
    {
        parent::setUp();

        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }

    /**
     * Test to instructor can submit comment/review
     */
    public function test_student_can_instructor_review()
    {
        $payload = [
            "meeting_id" => $this->meeting_id,
            "review" => $this->review
        ];
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->post('/api/v1/instructor/review/2', $payload);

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
            "meeting_id" => 123456,
            "review" => $this->review
        ];

        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'Failed to add review'], 500)
        ]);


        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/v1/instructor/review/2', $payload);

        // Assert the response is a server error (500 status code)
        $response->assertStatus(500);
        $responseData = $response->json('error');
        $this->assertEquals('Failed to add review', $responseData);
    }
}
