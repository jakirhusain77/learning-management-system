<?php

namespace Tests\Feature\StudentAssignments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;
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
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());

        StudentAssignment::factory(3)->create();

        $course = Course::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);

        $response = $this->get(
            route('student-assignments.index', ['course_id' => $course->id])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.enrollment.course.id', $course->id)
            ->assertJsonPath(
                'data.0.enrollment.course.course_name',
                $course->course_name
            );
    }

    /**
     * @test
     */
    public function itFiltersByCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory(3)->create();

        $batch = CourseBatch::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'batch_id' => $batch->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);
        $response = $this->get(
            route('student-assignments.index', [
                'course_batch_id' => $batch->id
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.enrollment.batch.id', $batch->id)
            ->assertJsonPath(
                'data.0.enrollment.batch.batch_date',
                $batch->batch_date
            );
    }

    /**
     * @test
     */
    public function itFiltersByTopic(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory(3)->create();

        $topic = Topic::factory()->create();

        $assignment = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);
        StudentAssignment::factory()->create([
            'assignment_id' => $assignment->id
        ]);
        $response = $this->get(
            route('student-assignments.index', [
                'topic_id' => $topic->id
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.assignment.topic.id', $topic->id)
            ->assertJsonPath('data.0.assignment.topic.title', $topic->title);
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory(10)->create();

        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4001',
            'course_id' => $course->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4002',
            'course_id' => $course->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4003',
            'course_id' => $course->id
        ]);

        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment1->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment2->id
        ]);

        $response = $this->get(
            route('student-assignments.index', [
                'course_id' => $course->id,
                'search' => 'EL-4'
            ])
        );

        $response
            ->assertOk()
            //            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.enrollment.course.id', $course->id)
            ->assertJsonPath(
                'data.0.enrollment.course.course_name',
                $course->course_name
            );
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory(10)->create();

        $batch = CourseBatch::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4001',
            'batch_id' => $batch->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4002',
            'batch_id' => $batch->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4003',
            'batch_id' => $batch->id
        ]);

        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment1->id
        ]);
        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment2->id
        ]);

        $response = $this->get(
            route('student-assignments.index', [
                'search' => 'EL-',
                'course_batch_id' => $batch->id
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.enrollment.batch.id', $batch->id)
            ->assertJsonPath(
                'data.0.enrollment.batch.batch_date',
                $batch->batch_date
            );
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificTopic(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StudentAssignment::factory(10)->create();

        $topic = Topic::factory()->create();
        $assignment = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);
        $assignment1 = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);
        $assignment2 = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);

        StudentAssignment::factory()->create([
            'assignment_id' => $assignment->id
        ]);
        StudentAssignment::factory()->create([
            'assignment_id' => $assignment1->id
        ]);
        StudentAssignment::factory()->create([
            'assignment_id' => $assignment2->id
        ]);

        $response = $this->get(
            route('student-assignments.index', [
                'search' => 'EL-',
                'topic_id' => $topic->id
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.assignment.topic.id', $topic->id)
            ->assertJsonPath('data.0.assignment.topic.title', $topic->title);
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
