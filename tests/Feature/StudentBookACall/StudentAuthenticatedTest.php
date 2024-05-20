<?php

namespace Tests\Feature\StudentBookACall;

use Tests\TestCase;

class StudentAuthenticatedTest extends TestCase
{
    protected $emailVerifiedToken;
    protected $bearerToken;
    protected $emailVerificationResponse;
    protected $passwordVerificationResponse;
    protected function setUp(): void
    {
        parent::setUp();
        $this->performEmailVerification();
        $this->performPasswordVerification();
    }
    protected function performEmailVerification()
    {
        $requestData = ['email' => 'dhayes@example.net'];
        $this->emailVerificationResponse = $this->post('/api/student/v1/login/email-verification', $requestData);
        $this->emailVerificationResponse->assertStatus(200);
        $content = $this->emailVerificationResponse->getContent();
        $jsonContent = json_decode($content, true);
        $this->emailVerifiedToken = $jsonContent['data']['token'];
    }
    protected function performPasswordVerification()
    {
        $requestData = [
            'token' => $this->emailVerifiedToken,
            'password' => '$2y$10$NXTDm3rqNRLEX0mJd0KLYe.Cakaymij38881Ea9/HEQCM0x57ILqm',
        ];
        $this->passwordVerificationResponse = $this->post('/api/student/v1/login/password-verification', $requestData);
        $this->passwordVerificationResponse->assertStatus(200);
        $content = $this->passwordVerificationResponse->getContent();
        $jsonContent = json_decode($content, true);
        $this->bearerToken = $jsonContent['data']['token'];
    }
}
