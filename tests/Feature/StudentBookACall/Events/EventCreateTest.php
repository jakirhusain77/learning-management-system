<?php

namespace Tests\Feature\StudentBookACall\Events;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Tests\TestCase;

class EventCreateTest extends BaseAuthenticationTest
{
    protected $header;
    protected $userId = 2;
    protected function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    public function test_authenticated_instructor_can_access_events()
    {
        // Make a GET request to the events endpoint
        $response = $this->withHeaders($this->header)->get('/api/v1/events/' . $this->userId);
        // Assert that the response is successful (200 status code)
        $response->assertStatus(200);
        $events = $response->json('data');
        $this->assertEquals($this->userId, $events['0']['user_id']);
    }
    public function test_it_creates_an_event_for_an_instructor()
    {
        // Mock the request payload
        $payload = [
            "title" => "Query Event 5",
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
        //$response->assertStatus(200);
        $responseData = $response->json();
        $this->assertArrayHasKey('event_type', $responseData);
        $this->assertEquals('Query Event 5', $responseData['event_type']['title']);
        $this->assertEquals('5', $responseData['event_type']['length']);
    }
}
