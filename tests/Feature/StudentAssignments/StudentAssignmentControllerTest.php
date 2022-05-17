<?php

namespace Tests\Feature\StudentAssignments;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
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
        $this->assertNotNull($response->json('meta.submitted_assignment'));
        $this->assertNotNull($response->json('meta.created_assignment'));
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
            route('student-assignments.index', ['course_id' => [$course->id]])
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
                'course_batch_id' => [$batch->id]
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
                'topic_id' => [$topic->id]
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
            'enrollment_code' => 'LS-4001',
            'course_id' => $course->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'LS-4002',
            'course_id' => $course->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'LS-4003',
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
                'course_id' => [$course->id],
                'search' => 'LS-4'
            ])
        );

        $response
            ->assertOk()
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
            'enrollment_code' => 'LS-4001',
            'batch_id' => $batch->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'LS-4002',
            'batch_id' => $batch->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'LS-4003',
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
                'search' => 'LS-',
                'course_batch_id' => [$batch->id]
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
        $topic = Topic::factory()->create();
        $assignment = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);

        StudentAssignment::factory(3)->create([
            'assignment_id' => $assignment->id
        ]);
        $response = $this->get(
            route('student-assignments.index', [
                'search' => 'LS',
                'topic_id' => [$topic->id]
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
        $enrollment1 = Enrollment::factory()->create();
        $enrollment2 = Enrollment::factory()->create();
        $package = Package::factory()->create();
        $course = Course::factory()->create();
        $response = $this->post(route('student-assignments.store'), [
            'enrollment_ids' => [
                $enrollment->id,
                $enrollment1->id,
                $enrollment2->id
            ],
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
        $this->assertDatabaseCount('student_assignments', 3);
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            'Student Assignments created successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatStudentAssignmentCanBeSubmitted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $response = $this->post(
            route('student-assignments.submit', $studentAssignment->id),
            [
                'file' => UploadedFile::fake()->create('file.docx')
            ]
        );
        $response->assertStatus(201);
        $this->assertDatabaseCount('results', 1);
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            StudentAssignment::STATUS_SUBMITTED,
            $studentAssignment->fresh()->status
        );
        $this->assertEquals(
            'Assignment submitted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatAlreadySubmittedStudentAssignmentCanNotBeSubmittedAgain(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_SUBMITTED
        ]);
        $response = $this->post(
            route('student-assignments.submit', $studentAssignment->id),
            [
                'file' => UploadedFile::fake()->create('file.docx')
            ]
        );
        $response->assertStatus(403);
        $this->assertEquals(
            'Can not submit an already submitted assignment',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatStudentAssignmentStatusCanBeChangedToReSubmit(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        // Sanctum::actingAs(User::factory()->create());

        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_SUBMITTED
        ]);

        $result = Result::factory()->create([
            'assignment_id' => $studentAssignment->id
        ]);

        $response = $this->post(
            route('student-assignments.re-submit', $studentAssignment->id),
            [
                'result_id' => $result->id,
                'reason' => 3
            ]
        );
        $response->assertStatus(200);
        $this->assertDatabaseCount('results', 1);
        $this->assertEquals('200', $response->json('status'));
        $this->assertEquals(
            StudentAssignment::STATUS_ACTIVE,
            $studentAssignment->fresh()->status
        );
        $this->assertEquals(
            Result::RESUBMIT,
            $studentAssignment->fresh()->results[0]->status
        );
        $this->assertEquals(
            'Assignment status changed to re-submit successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatGetStudentAssignmentResubmissionListIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $student = Student::factory()->create();

        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_SUBMITTED
        ]);

        $result = Result::factory()->create([
            'student_id' => $student->id,
            'assignment_id' => $studentAssignment->id
        ]);

        $response1 = $this->post(
            route('student-assignments.re-submit', $studentAssignment->id),
            [
                'result_id' => $result->id,
                'reason' => 3
            ]
        );

        $response = $this->get(
            route('student-assignments.resubmit-data', [
                $studentAssignment->id,
                $student->id
            ])
        );

        // dd($response->json());

        $response->assertStatus(200);
        // $this->assertDatabaseCount('results', 1);
        $this->assertEquals('200', $response->json('status'));
    }

    /**
     * @test
     */
    public function itCheckThatStudentAssignmentCanBeStoredAndTagsAreAttachedToAssignment(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $package = Package::factory()->create();
        $course = Course::factory()->create();
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        $response = $this->post(route('student-assignments.store'), [
            'enrollment_ids' => [$enrollment->id],
            'submission_last_date' => '2022-01-19',
            'number_of_exercises' => 7,
            'course_id' => $course->id,
            'package_id' => $package->id,
            'assignment_topic' => 'Test topic',
            'assignment_type' => Assignment::TYPE_WRITTEN,
            'plagiarism' => true,
            'word_count' => 1500,
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        $studentAssignment = StudentAssignment::query()->first();
        $assignment = Assignment::query()->first();
        $response->assertStatus(201);
        $this->assertDatabaseCount('student_assignments', 1);
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals($studentAssignment->assignment_id, $assignment->id);
        $this->assertCount(3, $assignment->tags);

        $this->assertEquals(
            'Student Assignments created successfully',
            $response->json('message')
        );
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
    public function itChecksThatMultipleStudentAssignmentCanBeUpdated(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        $studentAssignment = StudentAssignment::factory()->create();
        $studentAssignment1 = StudentAssignment::factory()->create();
        $studentAssignment2 = StudentAssignment::factory()->create();
        $response = $this->put(
            route(
                'student-assignments.update-multiple',
                $studentAssignment->id
            ),
            [
                'ids' => [
                    $studentAssignment->id,
                    $studentAssignment1->id,
                    $studentAssignment2->id
                ],
                'submission_last_date' => '2022-01-19',
                'number_of_exercises' => 7,
                'assignment_topic' => 'Test topic',
                'assignment_download_file' => 'https://www.google.com',
                'assignment_type' => Assignment::TYPE_WRITTEN,
                'plagiarism' => true,
                'word_count' => 1500,
                'tags' => [
                    ['key' => $tag1->id, 'value' => $tag1->name],
                    ['key' => $tag2->id, 'value' => $tag2->name],
                    ['key' => 0, 'value' => 'test 12'],
                    ['key' => 0, 'value' => 'test 1223'],
                    ['key' => 0, 'value' => 'test 1223324']
                ]
            ]
        );
        $response->assertOk();
        $this->assertEquals(
            '2022-01-19',
            $studentAssignment->fresh()->submission_last_date
        );
        $this->assertEquals(
            7,
            $studentAssignment->fresh()->number_of_exercises
        );
        $this->assertEquals(
            Assignment::TYPE_WRITTEN,
            $studentAssignment->fresh()->assignment->assignment_type
        );
        $this->assertEquals(
            1,
            $studentAssignment->fresh()->assignment->plagiarism
        );
        $this->assertEquals(
            1500,
            $studentAssignment->fresh()->assignment->word_count
        );
        $this->assertCount(5, $studentAssignment->fresh()->assignment->tags);
        $this->assertEquals(
            '2022-01-19',
            $studentAssignment1->fresh()->submission_last_date
        );
        $this->assertEquals(
            7,
            $studentAssignment1->fresh()->number_of_exercises
        );
        $this->assertEquals(
            Assignment::TYPE_WRITTEN,
            $studentAssignment1->fresh()->assignment->assignment_type
        );
        $this->assertEquals(
            1,
            $studentAssignment1->fresh()->assignment->plagiarism
        );
        $this->assertEquals(
            1500,
            $studentAssignment1->fresh()->assignment->word_count
        );
        $this->assertCount(5, $studentAssignment1->fresh()->assignment->tags);
        $this->assertEquals(
            '2022-01-19',
            $studentAssignment2->fresh()->submission_last_date
        );
        $this->assertEquals(
            7,
            $studentAssignment2->fresh()->number_of_exercises
        );
        $this->assertEquals(
            Assignment::TYPE_WRITTEN,
            $studentAssignment2->fresh()->assignment->assignment_type
        );
        $this->assertEquals(
            1,
            $studentAssignment2->fresh()->assignment->plagiarism
        );
        $this->assertEquals(
            1500,
            $studentAssignment2->fresh()->assignment->word_count
        );
        $this->assertCount(5, $studentAssignment2->fresh()->assignment->tags);
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            'Student Assignments updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentAssignmentCanBeUpdatedAndTagsCanBeSynced(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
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
                'word_count' => 1500,
                'tags' => [
                    ['key' => $tag1->id, 'value' => $tag1->name],
                    ['key' => $tag2->id, 'value' => $tag2->name],
                    ['key' => 0, 'value' => 'test 12'],
                    ['key' => 0, 'value' => 'test 1223'],
                    ['key' => 0, 'value' => 'test 1223324']
                ]
            ]
        );
        $response->assertOk();
        $this->assertNotNull($response->json('data.student_assignment'));
        $this->assertEquals(
            7,
            $response->json('data.student_assignment.number_of_exercises')
        );
        $this->assertCount(5, $studentAssignment->assignment->tags);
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
    }

    /**
     * @test
     */
    public function itChecksThatStudentAssignmentCanBeDeletedWithOnlyTheStatusActive(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $response = $this->delete(
            route('student-assignments.destroy', $studentAssignment->id)
        );
        $this->assertDeleted('student_assignments', [
            'id' => $studentAssignment->id
        ]);
        $this->assertEquals(
            'Student Assignment deleted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatMultipleStudentAssignmentCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $studentAssignment1 = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $response = $this->delete(
            route('student-assignments.delete-multiple'),
            ['ids' => [$studentAssignment->id, $studentAssignment1->id]]
        );
        $this->assertDeleted('student_assignments', [
            'id' => $studentAssignment->id
        ]);
        $this->assertDeleted('student_assignments', [
            'id' => $studentAssignment1->id
        ]);
        $this->assertEquals(
            'Student Assignments deleted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatMultipleStudentAssignmentCanBeDeletedWhereTheStatusIsNotSubmitted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_SUBMITTED
        ]);
        $studentAssignment1 = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $studentAssignment2 = StudentAssignment::factory()->create([
            'status' => StudentAssignment::STATUS_ACTIVE
        ]);
        $response = $this->delete(
            route('student-assignments.delete-multiple'),
            [
                'ids' => [
                    $studentAssignment->id,
                    $studentAssignment2->id,
                    $studentAssignment1->id
                ]
            ]
        );
        $this->assertModelExists($studentAssignment);
        $this->assertDeleted('student_assignments', [
            'id' => $studentAssignment2->id
        ]);
        $this->assertDeleted('student_assignments', [
            'id' => $studentAssignment1->id
        ]);
        $this->assertEquals(
            'Student Assignments deleted successfully',
            $response->json('message')
        );
    }
}
