<?php

namespace Tests\Feature\StudentBookACall\Meetings;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;

class CreateBookingTest extends StudentAuthenticatedTest
{
    public $header;
    protected function setUp(): void
    {
        parent::setUp();
        $this->header = ["Authorization" => 'Bearer ' . $this->bearerToken];
    }

    public function test_Meeting_created_sccessfully()
    {
    }
}
