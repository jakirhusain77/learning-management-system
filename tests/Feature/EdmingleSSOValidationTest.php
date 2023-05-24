<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Student\Entities\Student;
use Tests\TestCase;
use Firebase\JWT\JWT;

class EdmingleSSOValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function it_can_decode_the_jwt_token_with_the_public_key(): void
    {
        // create a student
        $student = Student::factory()->create();
        // create a token
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle',
                'iat' => $issuedAt,
                'exp' => $expire,
                'email' => $student->email
            ],
            env('JWT_TOKEN_PRIVATE_KEY'),
            'RS256'
        );

        // hit the api
        $response = $this->post(
            route('students.login-from-edmingle.sso-validation', [
                'token' => $token
            ])
        );

        // assert the responses
        $response->assertOk();
    }

    /**
     * @test
     */
    public function it_will_return_401_response_when_token_is_expired()
    {
        // create a student
        $student = Student::factory()->create();
        // create a token
        $issuedAt = time();
        $expire = $issuedAt - 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle',
                'iat' => $issuedAt,
                'exp' => $expire,
                'email' => $student->email
            ],
            env('JWT_TOKEN_PRIVATE_KEY'),
            'RS256'
        );

        // hit the api
        $response = $this->post(
            route('students.login-from-edmingle.sso-validation', [
                'token' => $token
            ])
        );

        // assert the responses
        $response->assertStatus(401);
    }

    /**
     * @test
     */
    public function it_will_return_200_response_when_token_is_not_expired()
    {
        // create a student
        $student = Student::factory()->create();
        // create a token
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle',
                'iat' => $issuedAt,
                'exp' => $expire,
                'email' => $student->email
            ],
            env('JWT_TOKEN_PRIVATE_KEY'),
            'RS256'
        );

        // hit the api
        $response = $this->post(
            route('students.login-from-edmingle.sso-validation', [
                'token' => $token
            ])
        );

        // assert the responses
        $response->assertOk();
    }
}
