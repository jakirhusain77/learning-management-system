<?php

namespace Tests\Feature\StudentBookACall\Slots;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;


class GetSlotTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $userId = 1;
    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to get user available slots with authentication
     */
    public function test_authenticated_get_user_available_slots()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/slots/?eventTypeId=358&startTime=2024-01-09T06:00:00.000Z&endTime=2024-05-31T06:00:00.000Z');

        $response->assertStatus(200);

        $responseData = $response->json();

        $this->assertEquals("Slots fetched successfully", $responseData['message']);
    }

    public function test_authenticated_get_user_available_slots_missing_event_type_id()
    {
        $response = $this->withHeaders($this->header)->get('/api/student/v1/slots/?startTime=2024-01-09T06:00:00.000Z&endTime=2024-05-31T06:00:00.000Z');

        $response->assertStatus(400);

        $responseData   = $response->json();
        // Assert the error message (assuming the error message key is 'error' and message details in 'message')
        $this->assertEquals("Failed to fetch slots", $responseData['error']);
    }

    public function test_authenticated_get_user_available_slots_missing_startTime_endTime()
    {
        $response = $this->withHeaders($this->header)->get('/api/student/v1/slots/?eventTypeId=358&endTime=2024-05-31T06:00:00.000Z');

        $response->assertStatus(500);

        $responseData   = $response->json();
        // Assert the error message (assuming the error message key is 'error' and message details in 'message')
        $this->assertEquals("Failed to fetch slots", $responseData['error']);
    }
}
