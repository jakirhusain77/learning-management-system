<?php

namespace Tests\Feature\StudentResults;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Tests\TestCase;

class StudentResultsControllerTest extends TestCase
{
    use RefreshDatabase;
    /**
     * @test
     */
    public function itChecksCsatFormFetchWithCourseFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->count(5)->create();
        
        $student = Student::factory()->create();
        
        $course = Course::factory()->create();
        
        $batch = CourseBatch::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'student_id' => $student->id
        ]);

        $student_assignment = StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id,
        ]);

       $result = Result::factory()->create([
            'assignment_id' => $student_assignment->id,
            'student_id' => $student->id
        ]);


        $response = $this->get(route('student-results.index',[$student->id,$course->id,$batch->id]));

        // dd($response->json());

        
        $response
            ->assertOk();

    }
}
