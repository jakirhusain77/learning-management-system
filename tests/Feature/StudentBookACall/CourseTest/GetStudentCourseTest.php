<?php

namespace Tests\Feature\StudentBookACall\StudentCourses;

use Tests\Feature\StudentBookACall\StudentAuthenticatedTest;
use Modules\Student\Entities\Student;

class GetStudentCourseTest extends StudentAuthenticatedTest
{
    protected $header;
    protected $userId = 1;
    public function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    /**
     * Test to get user available slots with authentication
     */
    public function test_get_course_of_student()
    {
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student/courses');
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals("Courses fetched successfully", $responseData['message']);
        $this->assertEquals($this->userId, $responseData['courses'][0]['pivot']['student_id']);
    }
    public function test_get_course_of_student_no_courses()
    {
        // Ensure the student has no courses
        $student = Student::find($this->userId);
        $student->courses()->detach();
        // Act: Make the request with headers and payload
        $response = $this->withHeaders($this->header)->get('/api/student/v1/student/courses');
        $response->assertStatus(200);
        $responseData = $response->json();
        $this->assertEquals("Courses fetched successfully", $responseData['message']);
        $this->assertEmpty($responseData['courses']);
    }
}
