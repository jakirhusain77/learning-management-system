<?php

namespace Tests\Feature\StudentAuth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class StudentAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = Student::factory()->create();

        $response = $this->post('api/v1/auth-student/login', [
            'email' => $user->email,
            'password' => 'password'
        ]);

        $this->assertEquals(
            'User logged in successful',
            $response->json('message')
        );
        $this->assertEquals($user->email, $response->json('data')['email']);
        $this->assertEquals(
            $user->full_name,
            $response->json('data')['full_name']
        );
        $this->assertNotNull('token', $response->json('data')['token']);
        $response->assertOk();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = Student::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password'
        ]);

        $this->assertGuest();
    }
}
