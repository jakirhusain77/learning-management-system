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

    /**
     * @test
     */
    public function it_returns_correct_response_when_jwt_decoded_correct_and_a_student_is_logged_in(): void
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
        $response
            ->assertOk()
            ->assertJsonFragment([
                'name' => $student->full_name,
                'email' => $student->email,
                'phone' => $student->phone
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'addressRequired',
                    'lms',
                    'enrollmentDataRequired',
                    'profileImage',
                    'userInfo' => ['name', 'email', 'phone']
                ]
            ]);
    }

    /**
     * @test
     */
    public function it_returns_correct_response_when__student_is_not_logged_in(): void
    {
        // create a token
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle',
                'iat' => $issuedAt,
                'exp' => $expire,
                'email' => 'test@example.com'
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
        $response
            ->assertStatus(401)
            ->assertJsonFragment([
                'status' => 'error',
                'data' => '',
                'message' => 'Invalid Token'
            ])
            ->assertJsonStructure(['data', 'message', 'status']);
    }

    /**
     * @test
     */
    public function it_will_return_200_response_when_token_issuer_is_edmingle()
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
    public function it_will_return_401_response_when_token_issuer_is_not_edmingle()
    {
        // create a student
        $student = Student::factory()->create();
        // create a token
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle45',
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
    public function it_will_return_401_email_is_not_add_in_the_token_payload()
    {
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'iss' => 'edmingle45',
                'iat' => $issuedAt,
                'exp' => $expire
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
    public function it_will_return_401_issuer_is_not_add_in_the_token_payload()
    {
        $issuedAt = time();
        $expire = $issuedAt + 36000;
        $token = JWT::encode(
            [
                'exp' => $expire,
                'iat' => $issuedAt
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
    public function it_will_return_401_expiration_is_not_add_in_the_token_payload()
    {
        // create a token
        $issuedAt = time();
        $token = JWT::encode(
            [
                'iat' => $issuedAt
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
}
