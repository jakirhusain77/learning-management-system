<?php

namespace Tests\Feature\StudentAuth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class StudentAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_can_authenticate_using_the_login_screen(): void
    {
        $user = Student::factory()->create();

        $response = $this->post('api/v1/student/login', [
            'userName' => $user->email,
            'password' => 'password'
        ]);
        $this->assertEquals(
            $user->email,
            $response->json('data')['userInfo']['email']
        );
        $this->assertEquals(
            $user->full_name,
            $response->json('data')['userInfo']['name']
        );
        $this->assertNotNull('token', $response->json('data')['token']);
        $response->assertOk();
    }

    public function test_students_can_not_authenticate_with_invalid_password(): void
    {
        $user = Student::factory()->create();

        $this->post('api/v1/student/login', [
            'email' => $user->email,
            'password' => 'wrong-password'
        ]);

        $this->assertGuest();
    }
}
