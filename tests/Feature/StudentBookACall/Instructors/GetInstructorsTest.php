<?php

namespace Tests\Feature\StudentBookACall\Instructors;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;

class GetInstructorsTest extends BaseAuthenticationTest
{
    protected $header;
    protected $id = 1;
    protected $full_name = " Enrique Hayes";
    protected function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    public function test_authenticated_user_can_access_instructors_list()
    {
        // Make a GET request to the events endpoint
        $response = $this->withHeaders($this->header)->get('/api/v1/instructors');
        // Assert that the response is successful (200 status code)
        $response->assertStatus(200);
        $events = $response->json('data');
        $this->assertEquals($this->id, $events['0']['id']);
        $this->assertEquals($this->full_name, $events['0']['full_name']);
    }
    public function test_unauthenticated_user_cannot_access_instructor_list()
    {
        // Make a GET request to the events endpoint without authentication
        $response = $this->get('/api/v1/instructors');
        // Assert that the response is unauthorized (401 status code)
        $response->assertStatus(401);
    }
    public function test_user_without_instructors_gets_empty_response()
    {
        // Make a GET request to the events endpoint
        $response = $this->withHeaders($this->header)->get('/api/v1/instructors');
        // Assert that the response is successful (200 status code)
        $response->assertStatus(200);
        $responseData = $response->json('data');
        $this->assertCount(0, $responseData);
    }
}
