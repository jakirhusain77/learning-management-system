<?php

namespace Tests\Feature\StudentBookACall\Slots;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\StudentBookACall\BaseAuthenticationTest;

class GetSlotTest extends BaseAuthenticationTest
{
    protected $header;
    protected $userId = 2;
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

        $payload = [
            "eventTypeId" => 358,
            "startTime" => "2024-01-09T06:00:00.000Z",
            "endTime" => "2024-05-31T06:00:00.000Z"
        ];

        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/slots/', $payload);

        dump($response);

        $responseData = $response->json();

        $response->assertStatus(200);
    }
}
