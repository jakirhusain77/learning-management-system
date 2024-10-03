<?php

namespace Tests\Feature\StudentBookACall;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class BaseAuthenticationTest extends TestCase
{
    public $bearerToken;
    public $email = "rajdeep@lawsikho.in";
    protected function setUp(): void
    {
        parent::setUp();
        $this->test_users_can_authenticate_using_the_login();
    }
    public function test_users_can_authenticate_using_the_login()
    {
        $response = $this->post('api/v1/login', [
            'email' => $this->email
            // 'password' => 'password'
        ]);

        $this->assertEquals(
            'User logged in successful',
            $response->json('message')
        );
        $this->assertEquals($this->email, $response->json('data')['email']);
        $this->assertNotNull('token', $response->json('data')['token']);
        $response->assertOk();
        $this->bearerToken = $response->json('data')['token'];
    }
    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $this->post('/login', [
            'email' => $this->email,
            'password' => 'wrong-password'
        ]);
        $this->assertGuest();
    }
}
