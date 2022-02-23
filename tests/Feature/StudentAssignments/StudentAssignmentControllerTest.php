<?php

namespace Tests\Feature\StudentAssignments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Tests\TestCase;

class StudentAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllStudentAssignmentsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory()
            ->count(20)
            ->create();
        $response = $this->get(route('student-assignments.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertEquals(20, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itCheckThatStudentAssignmentCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $package = Package::factory()->create();
        $course = Course::factory()->create();
        $response = $this->post(route('student-assignments.store'), [
            'enrollment_id' => $enrollment->id,
            'submission_last_date' => '2022-01-19',
            'number_of_exercises' => 7,
            'course_id' => $course->id,
            'package_id' => $package->id,
            'assignment_topic' => 'Test topic',
            'assignment_type' => Assignment::TYPE_WRITTEN,
            'plagiarism' => true,
            'word_count' => 1500
        ]);
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.student_assignment'));
        $this->assertEquals(
            'Student Assignment created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            $enrollment->id,
            $response->json('data.student_assignment.enrollment.id')
        );
        $this->assertEquals(
            StudentAssignment::STATUS_ACTIVE,
            $response->json('data.student_assignment.status')
        );
        $this->assertEquals(
            7,
            $response->json('data.student_assignment.number_of_exercises')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentAssignmentCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create();
        $response = $this->put(
            route('student-assignments.update', $studentAssignment->id),
            [
                'submission_last_date' => '2022-01-19',
                'number_of_exercises' => 7,
                'assignment_topic' => 'Test topic',
                'assignment_download_file' => 'https://www.google.com',
                'assignment_type' => Assignment::TYPE_WRITTEN,
                'plagiarism' => true,
                'word_count' => 1500
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.student_assignment'));
        $this->assertEquals(
            7,
            $response->json('data.student_assignment.number_of_exercises')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            'Student Assignment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheStudentAssignmentIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create();
        $response = $this->put(route('student-assignments.update', 893), [
            'submission_last_date' => '2022-01-19',
            'number_of_exercises' => 7,
            'assignment_topic' => 'Test topic',
            'assignment_download_file' => 'https://www.google.com',
            'assignment_type' => Assignment::TYPE_WRITTEN,
            'plagiarism' => true,
            'word_count' => 1500
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals(
            'Student Assignment Not Found',
            $response->json('message')
        );
    }
}
