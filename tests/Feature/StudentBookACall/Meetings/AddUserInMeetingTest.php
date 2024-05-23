<?php

namespace Tests\Feature\StudentBookACall\UserInMeetingTest;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;

class AddUserInMeetingTest extends BaseAuthenticationTest
{
    protected $header;
    protected $userId = 2541;
    public $first_name = "Madhu";
    public $last_name = "Verma";




    protected function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }

    /**

     * test_add_user_in_meeting_while_user_stored

     *

     * @return void

     */

    public function test_add_user_in_meeting_while_user_stored_as_instructor(): void
    {

        $payload = [

            'title' => 'Mrs.',

            'first_name' => $this->first_name,

            'last_name' => $this->last_name,

            'email' => "madhutest7@lawsikho.in",

            'password' => 'password',

            'password_confirmation' => 'password',

            'status' => 1,

            'role' => 'instructor',

            'phone' => '0987654321',

            'country_id' => 99,

            'job_roles' => [1],

            'calendly_link' => 'http://calendly.com',

            'is_instructor' => true

        ];

        $response = $this->withHeaders($this->header)->post('/api/v1/users', $payload);
        $responseData = $response->json();
        $this->assertEquals('User Created Successfully', $responseData['message']);

        $this->assertEquals($this->first_name, $responseData['data']['user']['first_name']);

        $this->assertEquals($this->last_name, $responseData['data']['user']['last_name']);

        $this->assertEquals("madhutest7@lawsikho.in", $responseData['data']['user']['email']);

        $this->assertEquals('http://calendly.com', $responseData['data']['user']['calendly_link']);
    }




    public function test_add_user_in_meeting_while_user_updated_as_instructor(): void
    {
        $payload = [

            'title' => 'Mrs.',

            'first_name' => $this->first_name,

            'last_name' => $this->last_name,

            'email' => 'cecil.kertzmann@example.org',

            'role' => 'instructor',

            'phone' => '1234567890',

            'country_id' => 99,

            'job_roles' => [1],

            'calendly_link' => 'http://calendly.com',

            'is_instructor' => true,

            'user_id' => $this->userId

        ];

        $response = $this->withHeaders($this->header)->put('/api/v1/users/' . $this->userId, $payload);

        $responseData = $response->json();

        $this->assertEquals('User updated successfully', $responseData['message']);

        $this->assertEquals($this->first_name, $responseData['data']['user']['first_name']);

        $this->assertEquals($this->last_name, $responseData['data']['user']['last_name']);

        $this->assertEquals('cecil.kertzmann@example.org', $responseData['data']['user']['email']);

        $this->assertEquals('http://calendly.com', $responseData['data']['user']['calendly_link']);
    }
}
