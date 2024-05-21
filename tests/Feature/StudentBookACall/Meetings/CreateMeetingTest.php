<?php

namespace Tests\Feature\StudentBookACall\Meetings;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use Illuminate\Support\Facades\Http;


class CreateMeetingTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $event_id = 438;
    protected $startTime = '2024-05-23T06:40:00.000Z';
    protected $endTime = '2024-05-23T06:45:00.000Z';
    protected $title = 'Testing with Madhu 6 - unit testing';

    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to get user available slots with authentication
     */
    public function test_it_can_create_meeting_for_student()
    {
        $payload = [
            'eventTypeId' => $this->event_id,
            'start' => $this->startTime, // Change the startTime, its mandatory
            'end' => $this->endTime, // Change the endTime, its mandatory
            'responses' => [
                'name' => 'Questions',
                'email' => 'madhu@lawsikho.in',
                'location' => 'Calcom HQ',
                'Question-1' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus eget auctor nisi, vitae feugiat velit. Donec eleifend nibh nec augue lobortis, ut posuere purus elementum. Nullam dignissim lacus non ullamcorper sollicitudin. Ut dignissim nunc lectus, sit amet elementum elit laoreet et. Proin porta risus augue. Donec tincidunt pulvinar vestibulum. Suspendisse lectus enim, lobortis vitae purus eget, ultrices faucibus purus. Vestibulum quis lacus nec nisl faucibus blandit cursus et libero. Interdum et malesuada fames ac ante ipsum primis in faucibus. Aliquam quis blandit dolor. Donec at mi neque. Etiam a augue leo.',
                'Question-2' => '32',
                'Question-3' => 'example@lawsikho.in',
                'Question-4' => ['1', '1', '0']
            ],
            'timeZone' => 'Asia/Kolkata',
            'metadata' => [],
            'language' => 'en',
            'title' => $this->title, // Change the title, its mandatory
            'description' => null,
            'status' => 'PENDING',
            'smsReminderNumber' => null
        ];

        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->post('/api/student/v1/booking/create', $payload);

        $response->assertStatus(200);

        $responseData = $response->json();

        $this->assertEquals("Booking has been created", $responseData['message']);
        $this->assertEquals($this->event_id, $responseData['data']['event_id']);
    }

    public function test_unauthenticated_student_cannot_create_meeting()
    {
        // Mock the request payload
        $payload = [
            'eventTypeId' => $this->event_id,
            'start' => $this->startTime,
            'end' => $this->endTime,
            'responses' => [
                'name' => 'Questions',
                'email' => 'madhu@lawsikho.in',
                'location' => 'Calcom HQ',
                'Question-1' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus eget auctor nisi, vitae feugiat velit. Donec eleifend nibh nec augue lobortis, ut posuere purus elementum. Nullam dignissim lacus non ullamcorper sollicitudin. Ut dignissim nunc lectus, sit amet elementum elit laoreet et. Proin porta risus augue. Donec tincidunt pulvinar vestibulum. Suspendisse lectus enim, lobortis vitae purus eget, ultrices faucibus purus. Vestibulum quis lacus nec nisl faucibus blandit cursus et libero. Interdum et malesuada fames ac ante ipsum primis in faucibus. Aliquam quis blandit dolor. Donec at mi neque. Etiam a augue leo.',
                'Question-2' => '32',
                'Question-3' => 'example@lawsikho.in',
                'Question-4' => ['1', '1', '0']
            ],
            'timeZone' => 'Asia/Kolkata',
            'metadata' => [],
            'language' => 'en',
            'title' => $this->title,
            'description' => null,
            'status' => 'PENDING',
            'smsReminderNumber' => null
        ];

        // Act: Make the request with headers and payload
        $response = $this->post('/api/student/v1/booking/create', $payload);

        // Assert the response is unauthorized (401 status code)
        $response->assertStatus(401);
    }

    public function test_it_fails_to_create_meeting_with_invalid_data()
    {
        // Mock the request payload with missing title
        $payload = [
            'eventTypeId' => $this->event_id,
            'start' => '',
            'end' => '',
            'responses' => [],
            'timeZone' => '',
            'metadata' => [],
            'language' => 'en',
            'title' => '',
            'description' => null,
            'status' => 'PENDING',
            'smsReminderNumber' => null
        ];

        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->post('/api/student/v1/booking/create', $payload);

        $response->assertStatus(400);
    }

    public function test_it_handles_server_error_while_creating_meeting()
    {
        // Mock the request payload
        $payload = [
            'eventTypeId' => $this->event_id,
            'start' => $this->startTime,
            'end' => $this->endTime,
            'responses' => [
                'name' => 'Questions',
                'email' => 'madhu@lawsikho.in',
                'location' => 'Calcom HQ',
                'Question-1' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus eget auctor nisi, vitae feugiat velit. Donec eleifend nibh nec augue lobortis, ut posuere purus elementum. Nullam dignissim lacus non ullamcorper sollicitudin. Ut dignissim nunc lectus, sit amet elementum elit laoreet et. Proin porta risus augue. Donec tincidunt pulvinar vestibulum. Suspendisse lectus enim, lobortis vitae purus eget, ultrices faucibus purus. Vestibulum quis lacus nec nisl faucibus blandit cursus et libero. Interdum et malesuada fames ac ante ipsum primis in faucibus. Aliquam quis blandit dolor. Donec at mi neque. Etiam a augue leo.',
                'Question-2' => '32',
                'Question-3' => 'example@lawsikho.in',
                'Question-4' => ['1', '1', '0']
            ],
            'timeZone' => 'Asia/Kolkata',
            'metadata' => [],
            'language' => 'en',
            'title' => $this->title,
            'description' => null,
            'status' => 'PENDING',
            'smsReminderNumber' => null
        ];

        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'Something went wrong'], 500)
        ]);

        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/student/v1/booking/create', $payload);

        // Assert the response is a server error (500 status code)
        $response->assertStatus(500);
        $responseData = $response->json('error');
        $this->assertEquals('Something went wrong', $responseData);
    }
}
