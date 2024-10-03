<?php

namespace Tests\Feature\StudentBookACall\Instructors;

use phpDocumentor\Reflection\Types\Parent_;
use phpDocumentor\Reflection\Types\Void_;
use Tests\Feature\StudentBookACall\BaseAuthenticationTest;

use function PHPUnit\Framework\assertEquals;

class GetInstructorSearchTest extends BaseAuthenticationTest
{
    protected $header;
    protected $fullname = "Mr. Rajdeep Rangra";
    protected $firstname = "Rajdeep";
    protected $lastname = "Rangra";


    public function setUp(): void
    {
        Parent::setUp();
        $this->header = ["Authorization" => "Bearer " . $this->bearerToken];
    }

    public function test_authenticated_user_can_search_instructors_list()
    {
        $response = $this->withHeaders($this->header)->get('api/v1/instructors?search=Rajdeep');
        $response->assertStatus(200);
        $this->assertEquals(2, $response->json('data')[0]['id']);
    }

    public function test_no_user_found_search_instructors_list()
    {
        $response = $this->withHeaders($this->header)->get('api/v1/instructors?search=tesr');
        $response->assertStatus(200);
        $responseData = $response->json('data');
        $this->assertCount(0, $responseData);
    }
}
