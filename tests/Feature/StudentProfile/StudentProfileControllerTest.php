<?php

namespace Tests\Feature\StudentProfile;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class StudentProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksStudentProfileFetchIsWorking(): void
    {
        Sanctum::actingAs(Student::factory()->create());

        $Student = Student::factory()->create();
        $response = $this->get(route('student_profile.index'));

        $response->assertStatus(200);
    }
}
