<?php
namespace Tests\Feature\StudentBookACall\Meetings;
use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Response;
class CancelMeetingTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $meetingId = 6564;
    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to cancel meetings
     */
    public function test_it_can_cancel_meeting_of_student()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->post("/api/student/v1/booking/$this->meetingId/cancel");
        $response->assertStatus(200);
        $response->assertStatus(Response::HTTP_OK)
                 ->assertJson([
                     'status' => 'success',
                     'message' => 'Booking has been cancelled',
                 ]);
    }
    public function test_unauthenticated_student_cannot_create_meeting()
    {
        // Act: Make the request with headers and payload
        $response = $this->post("/api/student/v1/booking/$this->meetingId/cancel");
        // Assert the response is unauthorized (401 status code)
        $response->assertStatus(401);
    }
    public function it_handles_non_existent_bookings()
    {
        // Mock the HTTP client response for 404 (not found)
        Http::fake([
            '*' => Http::response([], Response::HTTP_NOT_FOUND),
        ]);
        // Make the cancel request with a non-existent booking ID
        $response = $this->post("/api/student/v1/booking/9999/cancel");
        // Assert the response
        $response->assertStatus(Response::HTTP_NOT_FOUND)
                 ->assertJson(['error' => 'Booking not found']);
    }
    public function test_it_handles_server_error_while_creating_meeting()
    {
        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'Something went wrong'], 500)
        ]);
        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post("/api/student/v1/booking/$this->meetingId/cancel");
        // Assert the response is a server error (500 status code)
        $response->assertStatus(500);
        $responseData = $response->json('error');
        $this->assertEquals('Something went wrong', $responseData);
    }
}
