<?php

namespace Tests\Feature\StudentBookACall\Events;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;

class CreateInstructorEventTest extends BaseAuthenticationTest
{
    protected $header;

    protected $userId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }

    public function test_it_creates_an_event_for_an_instructor()
    {
        // Mock the request payload
        $payload = [
            "title" => "Query Event 8",
            "length" => 5,
            "metadata" => [],
            "bookingFields" => [
                [
                    "name" => "Question 1",
                    "type" => "text",
                    "label" => "Question 1",
                    "placeholder" => "Enter Question 1",
                    "required" => true,
                    "editable" => "user",
                    "sources" => [
                        [
                            "id" => "user",
                            "type" => "user",
                            "label" => "User",
                            "fieldRequired" => true
                        ]
                    ]
                ],
                [
                    "name" => "Question 2",
                    "type" => "number",
                    "label" => "Question 2",
                    "placeholder" => "Enter Question 2",
                    "required" => true,
                    "editable" => "user",
                    "sources" => [
                        [
                            "id" => "user",
                            "type" => "user",
                            "label" => "User",
                            "fieldRequired" => true
                        ]
                    ]
                ],
                [
                    "name" => "Question 3",
                    "type" => "email",
                    "label" => "Question 3",
                    "placeholder" => "Enter Question 3",
                    "required" => true,
                    "editable" => "user",
                    "sources" => [
                        [
                            "id" => "user",
                            "type" => "user",
                            "label" => "User",
                            "fieldRequired" => true
                        ]
                    ]
                ],
                [
                    "name" => "Question 4",
                    "type" => "checkbox",
                    "label" => "Question 4",
                    "placeholder" => "Enter Question 4",
                    "required" => true,
                    "editable" => "user",
                    "sources" => [
                        [
                            "id" => "1",
                            "type" => "checkbox",
                            "label" => "Male"
                        ],
                        [
                            "id" => "2",
                            "type" => "checkbox",
                            "label" => "Female"
                        ],
                        [
                            "id" => "3",
                            "type" => "checkbox",
                            "label" => "Other"
                        ]
                    ]
                ]
            ]
        ];

        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/v1/event/create/' . $this->userId, $payload);

        // Assert the response is successful
        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertArrayHasKey('event_type', $responseData);
        $this->assertEquals('Query Event 8', $responseData['event_type']['title']);
        $this->assertEquals('5', $responseData['event_type']['length']);
    }

    public function test_it_fails_to_create_event_with_invalid_data()
    {
        // Mock the request payload with missing title
        $payload = [
            "length" => 5,
            "metadata" => [],
            "bookingFields" => []
        ];

        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/v1/event/create/' . $this->userId, $payload);

        // Assert the response has validation errors (422 status code)
        $response->assertStatus(400);
    }

    public function test_unauthenticated_user_cannot_create_event()
    {
        // Mock the request payload
        $payload = [
            "title" => "Query Event 5",
            "length" => 5,
            "metadata" => [],
            "bookingFields" => []
        ];

        // Make the POST request to the route without authentication
        $response = $this->post('/api/v1/event/create/' . $this->userId, $payload);

        // Assert the response is unauthorized (401 status code)
        $response->assertStatus(401);
    }

    public function test_it_handles_server_error_while_creating_event()
    {
        // Mock the request payload
        $payload = [
            "title" => "Query Event 5",
            "length" => 5,
            "metadata" => [],
            "bookingFields" => []
        ];

        // Mock the HTTP response to simulate a server error
        Http::fake([
            '*' => Http::response(['error' => 'Something went wrong'], 500)
        ]);

        // Make the POST request to the route
        $response = $this->withHeaders($this->header)->post('/api/v1/event/create/' . $this->userId, $payload);

        // Assert the response is a server error (500 status code)
        $response->assertStatus(500);
        $responseData = $response->json('error');
        $this->assertEquals('Something went wrong', $responseData);
    }
}
