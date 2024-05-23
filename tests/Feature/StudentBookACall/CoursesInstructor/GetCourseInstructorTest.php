<?php

namespace Tests\Feature\StudentBookACall\CoursesInstructor;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use App\Models\User;

class GetCourseInstructorTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $userId = 50;
    protected $courseId = 6;
    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to get instructor of a course with authentication
     */
    public function test_get_instructor_of_course()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/courses/instructor/' . $this->courseId);
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals("Instructors fetched successfully", $responseData['message']);
        $this->assertEquals($this->userId, $responseData['instrucors'][0]['id']);
    }
    public function test_course_without_instructor_gets_empty_response()
    {
        // Ensure the student has no courses
        $student = User::find($this->userId);
        $student->instructor_results()->delete();
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/courses/instructor/' . $this->courseId);
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals("Instructors fetched successfully", $responseData['message']);
        $this->assertEmpty($responseData['instrucors']);
    }
}
