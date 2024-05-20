<?php

namespace Tests\Feature\StudentBookACall\Events;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EditInstructorEventTest extends BaseAuthenticationTest
{
    protected $event_id;
    protected $header;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock user authentication
        $this->event_id = 432;
        $this->header = [
            'Authorization' => 'Bearer ' . $this->bearerToken
        ];
    }

    public function test_it_updates_an_event_successfully()
    {
        // Mock the request payload
        $payload = [
            'title' => 'Query Event 8 - Unit Testing',
            'bookingFields' => [
                [
                    'name' => 'Question 1',
                    'type' => 'text',
                    'label' => 'Question 1',
                    'placeholder' => 'Enter Question 1',
                    'required' => true,
                    'editable' => 'user',
                    'sources' => [
                        [
                            'id' => 'user',
                            'type' => 'user',
                            'label' => 'User',
                            'fieldRequired' => true
                        ]
                    ]
                ]
            ]
        ];

        // Make the PUT request to the route
        $response = $this->withHeaders($this->header)->put('/api/v1/event/edit/' . $this->event_id, $payload);

        // Assert the response is successful
        $response->assertStatus(200);
        $responseData = $response->json('eventData');
        $this->assertEquals('Query Event 8 - Unit Testing', $responseData['event_title']);
        $this->assertEquals(Str::slug('Query Event 8 - Unit Testing'), $responseData['event_slug']);
    }

    public function test_it_returns_event_not_found()
    {
        // Mock the request payload
        $payload = [
            'title' => 'Query Event 8 - Unit Testing',
            'bookingFields' => [
                [
                    'name' => 'Question 1',
                    'type' => 'text',
                    'label' => 'Question 1',
                    'placeholder' => 'Enter Question 1',
                    'required' => true,
                    'editable' => 'user',
                    'sources' => [
                        [
                            'id' => 'user',
                            'type' => 'user',
                            'label' => 'User',
                            'fieldRequired' => true
                        ]
                    ]
                ]
            ]
        ];

        // Make the PUT request to the route with a non-existing event ID
        $response = $this->withHeaders($this->header)->put('/api/v1/event/edit/999', $payload);

        // Assert the response is 404 not found
        $response->assertStatus(404);
        $response->assertJson(['message' => 'Event not found']);
    }

    public function test_it_handles_failed_update_in_third_party_api()
    {
        // Mock the request payload
        $payload = [
            'title' => 'Query Event 8 - Unit Testing',
            'bookingFields' => [
                [
                    'name' => 'Question 1',
                    'type' => 'text',
                    'label' => 'Question 1',
                    'placeholder' => 'Enter Question 1',
                    'required' => true,
                    'editable' => 'user',
                    'sources' => [
                        [
                            'id' => 'user',
                            'type' => 'user',
                            'label' => 'User',
                            'fieldRequired' => true
                        ]
                    ]
                ]
            ]
        ];

        // Fake the HTTP response to simulate a failed update in the third-party API
        Http::fake([
            '*' => Http::response([
                'message' => 'invalid_type in \'bookingFields\': Expected array, received object'
            ], 400)
        ]);

        // Make the PUT request to the route
        $response = $this->withHeaders($this->header)->put('/api/v1/event/edit/' . $this->event_id, $payload);

        // Assert the response is 400 bad request
        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Failed to update event in the third-party API',
            'status' => 400,
            'response' => json_encode([
                'message' => 'invalid_type in \'bookingFields\': Expected array, received object'
            ])
        ]);
    }

    public function test_it_handles_server_error_while_creating_event()
    {
        // Mock the request payload
        $payload = [
            'title' => 'Query Event 8 - Unit Testing',
            'bookingFields' => [
                [
                    'name' => 'Question 1',
                    'type' => 'text',
                    'label' => 'Question 1',
                    'placeholder' => 'Enter Question 1',
                    'required' => true,
                    'editable' => 'user',
                    'sources' => [
                        [
                            'id' => 'user',
                            'type' => 'user',
                            'label' => 'User',
                            'fieldRequired' => true
                        ]
                    ]
                ]
            ]
        ];

        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'An error occurred while updating event'], 500)
        ]);

        // Make the PUT request to the route
        $response = $this->withHeaders($this->header)->put('/api/v1/event/edit/' . $this->event_id, $payload);

        // Debug the response body
        $responseData = $response->json();
        $response->assertStatus(500);
        $responseData = $response->json();

        // Assert the response structure and values
        $this->assertEquals('Failed to update event in the third-party API', $responseData['message']);
        $this->assertEquals(500, $responseData['status']);
        $this->assertEquals('{"error":"An error occurred while updating event"}', $responseData['response']);
    }
}
