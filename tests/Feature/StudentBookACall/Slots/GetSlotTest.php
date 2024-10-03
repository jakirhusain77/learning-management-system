<?php

namespace Tests\Feature\StudentBookACall\Slots;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;

class GetSlotTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $startTime;
    protected $eventTypeId;
    protected $endTime;
    protected $url;
    public function setUp(): void
    {
        parent::setUp();
        $this->eventTypeId = 342;
        $this->startTime = "2024-04-09T06:00:00.000Z";
        $this->endTime = "2024-05-31T06:00:00.000Z";
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
        $this->url = '/api/student/v1/slots?eventTypeId=' . $this->eventTypeId . "&startTime=" . $this->startTime . "&endTime=" . $this->endTime;
    }
    /**
     * Test to get user available slots with authentication
     */
    public function test_get_user_available_slots()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get($this->url);
        // Log the response for debugging
        info($response->getContent());
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals("Slots fetched successfully", $responseData['message']);
    }
    public function test_get_user_available_slots_missing_event_type_id()
    {
        $this->url = '/api/student/v1/slots' . "?startTime=" . $this->startTime . "&endTime=" . $this->endTime;
        $response = $this->withHeaders($this->header)->get($this->url);
        // Log the response for debugging
        info($response->getContent());
        $response->assertStatus(400);
        $responseData = $response->json();
        // Assert the error message (assuming the error message key is 'error' and message details in 'message')
        $this->assertEquals("Failed to fetch slots", $responseData['error']);
    }
    public function test_get_user_available_slots_missing_startTime_endTime()
    {
        $this->url = '/api/student/v1/slots?eventTypeId=' . $this->eventTypeId;
        $response = $this->withHeaders($this->header)->get($this->url);
        // Log the response for debugging
        info($response->getContent());
        $response->assertStatus(500);
        $responseData = $response->json();
        // Assert the error message (assuming the error message key is 'error' and message details in 'message')
        $this->assertEquals("Failed to fetch slots", $responseData['error']);
    }
}
