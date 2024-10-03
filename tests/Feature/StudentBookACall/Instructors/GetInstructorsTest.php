<?php

namespace Tests\Feature\StudentBookACall\Instructors;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Http;

class GetInstructorsTest extends BaseAuthenticationTest
{
    protected $header;
    protected $userId = 2520;
    protected $full_name = " Douglas Will";

    public function setup(): void
    {
        Parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }

    public function test_authenticated_user_can_access_instructors_list()
    {
        $response = $this->withHeaders($this->header)->get('api/v1/instructors');

        $response->assertStatus(200);
        $events = $response->json('data');
        $this->assertEquals($this->userId, $events[0]['id']);
        $this->assertEquals($this->full_name, $events['0']['full_name']);
    }

    public function test_unauthenticated_user_cannot_access_instructor_list()
    {
        $response = $this->get('api/v1/instructors');

        $response->assertStatus(401);
    }

    public function test_user_without_instructors_gets_empty_response()
    {
        $response = $this->withHeaders($this->header)->get('api/v1/instructors');

        $response->assertStatus(200);
        $responseData = $response->json('data');
        $this->assertCount(0, $responseData);
    }
}
