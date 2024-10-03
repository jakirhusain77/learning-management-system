<?php

namespace Tests\Feature\StudentBookACall\Instructors;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;

class InstructorExportTest extends BaseAuthenticationTest
{
    protected $header;

    protected function setUp(): void
    {
        parent::setUp();

        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }

    public function test_authenticated_user_can_exoport_instructors()
    {
        $response = $this->withHeaders($this->header)->get('/api/v1/instructors/export');

        // Assert the response status
        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Instructor Csv file exporting started'
            ]);
    }
    public function test_unauthenticated_user_cannot_exoport_instructors()
    {
        // Make a GET request to the events endpoint without authentication
        $result = $this->get('/api/v1/instructors/export');

        // Assert that the result is unauthorized (401 status code)
        $result->assertStatus(401);
    }
}
