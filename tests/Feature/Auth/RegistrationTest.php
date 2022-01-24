<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_can_register()
    {
        $response = $this->post('api/v1/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertEquals('User registered successfully', $response->json('message'));
        $this->assertEquals('Test User', $response->json('data')['name']);
        $this->assertEquals('test@example.com', $response->json('data')['email']);
        $this->assertNotNull('token', $response->json('data')['token']);
        $response->assertOk();
    }
}
