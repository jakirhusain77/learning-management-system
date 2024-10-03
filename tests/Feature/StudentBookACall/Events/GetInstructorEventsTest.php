<?php

namespace Tests\Feature\StudentBookACall\Events;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;

class GetInstructorEventsTest extends BaseAuthenticationTest
{
    protected $header;

    protected $userId = 1;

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

    public function test_unauthenticated_user_cannot_access_events()
    {
        // Make a GET request to the events endpoint without authentication
        $response = $this->get('/api/v1/events/' . $this->userId);

        // Assert that the response is unauthorized (401 status code)
        $response->assertStatus(401);
    }

    public function test_user_without_events_gets_empty_response()
    {
        $this->userId = 199;

        // Make a GET request to the events endpoint
        $response = $this->withHeaders($this->header)->get('/api/v1/events/' . $this->userId);

        // Assert that the response is successful (200 status code)
        $response->assertStatus(200);

        $responseData = $response->json('data');
        $this->assertCount(0, $responseData);
    }
}
