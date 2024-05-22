<?php

namespace Tests\Feature\StudentBookACall\Meetings;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use Illuminate\Support\Carbon;


class StudentMeetingsTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $currentTime;

    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];

        $this->currentTime = Carbon::now('Asia/Kolkata');
    }
    /**
     * Test to get student's meetings with authentication
     */
    public function test_get_meetings_of_student()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student-meetings');

        $response->assertStatus(200);

        $responseData = $response->json();

        $result = $this->currentTime < $responseData['data'][0]['meeting_start_time'];

        $this->assertTrue($result);
    }

    public function it_can_retrieve_cancelled_calls()
    {
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student-meetings?meeting_status=cancelled_calls');

        $response->assertStatus(200);

        $responseData = $response->json();

        $this->assertEquals('CANCELLED', $responseData['data'][0]['meeting_status']);
    }

    /** @test */
    public function it_can_retrieve_upcoming_calls()
    {
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student-meetings?meeting_status=cupcoming_calls');

        $response->assertStatus(200);

        $responseData = $response->json();

        $result = $this->currentTime < $responseData['data'][0]['meeting_start_time'];

        $this->assertTrue($result);
    }

    /** @test */
    public function it_can_retrieve_passed_calls()
    {
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student-meetings?meeting_status=passed_calls');

        $response->assertStatus(200);

        $responseData = $response->json();

        $result = $this->currentTime > $responseData['data'][0]['meeting_start_time'];

        $this->assertTrue($result);
    }
}
