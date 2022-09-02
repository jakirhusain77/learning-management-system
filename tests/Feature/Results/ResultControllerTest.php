<?php

namespace Tests\Feature\Results;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;
use Tests\TestCase;

class ResultControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllResultsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('results.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itChecksThatSearchWorksWithStudentName(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create(['full_name' => 'Test1']);
        Result::factory()
            ->count(3)
            ->create();
        Result::factory()->create(['student_id' => $student->id]);
        $response = $this->get(route('results.index', ['search' => 'Test1']));
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals(1, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itChecksThatSearchWorksWithTopicTitle(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()
            ->for(
                Assignment::factory()->for(
                    Topic::factory(['title' => 'test title'])
                )
            )
            ->create();
        Result::factory()
            ->count(3)
            ->create();
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);
        $response = $this->get(
            route('results.index', ['search' => 'test title'])
        );
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals(1, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itChecksThatSearchWorksWithTopicId(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()
            ->for(Assignment::factory())
            ->create();
        Result::factory()
            ->count(3)
            ->create();
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);
        $response = $this->get(
            route('results.index', [
                'search' => $studentAssignment->assignment->topic_id
            ])
        );
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals(1, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itChecksThatSearchWorksWithEnrollmentCode(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $studentAssignment = StudentAssignment::factory()->create();
        $studentAssignment1 = StudentAssignment::factory()->create();
        Result::factory()
            ->count(3)
            ->create(['assignment_id' => $studentAssignment1->id]);
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);
        $response = $this->get(
            route('results.index', [
                'search' => $studentAssignment->enrollment->enrollment_code
            ])
        );
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $this->assertEquals(1, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()
            ->count(3)
            ->create();

        $course = Course::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        $studentAssignment = StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);

        $response = $this->get(
            route('results.index', ['course_id' => $course->id])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.student_assignment.id',
                $studentAssignment->id
            )
            ->assertJsonPath(
                'data.0.enrollment.id',
                $studentAssignment->enrollment_id
            );
    }

    /**
     * @test
     */
    public function itFiltersByAssignmentType(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assignment = Assignment::factory()->create([
            'assignment_type' => Assignment::TYPE_SUBJECTIVE
        ]);
        $studentAssignment = StudentAssignment::factory()->create([
            'assignment_id' => $assignment->id
        ]);
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);

        $response = $this->get(
            route('results.index', [
                'assignment_type' => Assignment::TYPE_SUBJECTIVE
            ])
        );

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationOverDue(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(2)
            ->create([
                'status' => Result::ACTIVE,
                'evaluation_due_date' => now()
                    ->subDays(4)
                    ->format('Y-m-d')
            ]);
        Result::factory()
            ->count(3)
            ->create([
                'status' => Result::ACTIVE,
                'evaluation_due_date' => now()
                    ->addDays(4)
                    ->format('Y-m-d')
            ]);

        $response = $this->get(
            route('results.index', [
                'evaluation_status' => 'Evaluation OverDue'
            ])
        );

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationDue(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(2)
            ->create([
                'status' => Result::ACTIVE,
                'evaluation_due_date' => now()
                    ->subDays(4)
                    ->format('Y-m-d')
            ]);
        Result::factory()
            ->count(3)
            ->create([
                'status' => Result::ACTIVE,
                'evaluation_due_date' => now()
                    ->addDays(4)
                    ->format('Y-m-d')
            ]);

        $response = $this->get(
            route('results.index', [
                'evaluation_status' => 'Evaluation Due'
            ])
        );

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationCompleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(2)
            ->create([
                'status' => Result::ACTIVE
            ]);
        Result::factory()
            ->count(3)
            ->create([
                'status' => Result::EVALUATED
            ]);

        $response = $this->get(
            route('results.index', [
                'evaluation_status' => 'Evaluation Completed'
            ])
        );

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationAll(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(2)
            ->create([
                'status' => Result::ACTIVE
            ]);
        Result::factory()
            ->count(3)
            ->create([
                'status' => Result::EVALUATED
            ]);

        $response = $this->get(
            route('results.index', [
                'evaluation_status' => 'All'
            ])
        );

        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()
            ->count(3)
            ->create();

        $batch = CourseBatch::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'batch_id' => $batch->id
        ]);
        $studentAssignment = StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id
        ]);
        Result::factory()->create(['assignment_id' => $studentAssignment->id]);

        $response = $this->get(
            route('results.index', ['batch_ids' => [$batch->id]])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.student_assignment.id',
                $studentAssignment->id
            )
            ->assertJsonPath(
                'data.0.enrollment.id',
                $studentAssignment->enrollment_id
            );
    }

    /**
     * @test
     */
    public function itFiltersByStudent(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()
            ->count(5)
            ->create();

        $student = Student::factory()->create();

        Result::factory()->create(['student_id' => $student->id]);

        $response = $this->get(
            route('results.index', ['student' => $student->id])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.id', $student->id)
            ->assertJsonPath('data.0.student.full_name', $student->full_name);
    }

    /**
     * @test
     */
    public function itFiltersByEvaluator(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()
            ->count(5)
            ->create();

        $evaluator = User::factory()->create();

        Result::factory()->create(['evaluator_id' => $evaluator->id]);

        $response = $this->get(
            route('results.index', ['evaluator' => $evaluator->id])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.evaluator.id', $evaluator->id)
            ->assertJsonPath(
                'data.0.evaluator.first_name',
                $evaluator->first_name
            )
            ->assertJsonPath(
                'data.0.evaluator.last_name',
                $evaluator->last_name
            );
    }

    /**
     * @test
     */
    public function itFiltersBySubmittedDateFrom(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->create([
            'submitted_date' => today()
                ->subDays(5)
                ->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()->format('Y-m-d')
        ]);
        $response = $this->get(
            route('results.index', [
                'submitted_date_from' => today()->format('Y-m-d')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.submitted_date', today()->format('Y-m-d'));
    }

    /**
     * @test
     */
    public function itFiltersBySubmittedDateTo(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->create([
            'submitted_date' => today()
                ->subDays(5)
                ->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()
                ->addDays(2)
                ->format('Y-m-d')
        ]);
        $response = $this->get(
            route('results.index', [
                'submitted_date_to' => today()->format('Y-m-d')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath(
                'data.0.submitted_date',
                today()
                    ->subDays(5)
                    ->format('Y-m-d')
            )
            ->assertJsonPath('data.1.submitted_date', today()->format('Y-m-d'));
    }

    /**
     * @test
     */
    public function itFiltersBySubmittedDateFromAndSubmittedDateTo(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->create([
            'submitted_date' => today()
                ->subDays(5)
                ->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()
                ->addDay()
                ->format('Y-m-d')
        ]);
        Result::factory()->create([
            'submitted_date' => today()
                ->addDays(5)
                ->format('Y-m-d')
        ]);
        $response = $this->get(
            route('results.index', [
                'submitted_date_from' => today()->format('Y-m-d'),
                'submitted_date_to' => today()
                    ->addDay()
                    ->format('Y-m-d')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.submitted_date', today()->format('Y-m-d'));
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationDateFrom(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->create([
            'evaluation_date' => today()
                ->subDays(5)
                ->format('Y-m-d')
        ]);
        Result::factory()->create([
            'evaluation_date' => today()->format('Y-m-d')
        ]);
        $response = $this->get(
            route('results.index', [
                'evaluation_date_from' => today()->format('Y-m-d')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.evaluation_date',
                today()->format('Y-m-d h:i:s a')
            );
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationDateTo(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Result::factory()->create([
            'evaluation_date' => today()
                ->subDays(5)
                ->format('Y-m-d h:i:s a')
        ]);
        Result::factory()->create([
            'evaluation_date' => today()->format('Y-m-d h:i:s a')
        ]);
        Result::factory()->create([
            'evaluation_date' => today()
                ->addDays(2)
                ->format('Y-m-d h:i:s a')
        ]);
        $response = $this->get(
            route('results.index', [
                'evaluation_date_to' => today()->format('Y-m-d h:i:s a')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath(
                'data.0.evaluation_date',
                today()
                    ->subDays(5)
                    ->format('Y-m-d h:i:s a')
            )
            ->assertJsonPath(
                'data.1.evaluation_date',
                today()->format('Y-m-d h:i:s a')
            );
    }

    /**
     * @test
     */
    public function itFiltersByEvaluationDateFromAndEvaluationDateTo(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // Results evaluated 5 days ago
        Result::factory()
            ->count(5)
            ->create([
                'evaluation_due_date' => today()
                    ->subDays(5)
                    ->format('Y-m-d')
            ]);

        // Result evaluated today
        Result::factory()
            ->count(5)
            ->create(['evaluation_due_date' => today()->format('Y-m-d')]);

        // Result will be evaluated tomorrow
        Result::factory()
            ->count(5)
            ->create([
                'evaluation_due_date' => today()
                    ->addDay()
                    ->format('Y-m-d'),
                'created_at' => now()->addMinutes(10)
            ]);

        // Result will be evaluated after 5 days
        Result::factory()
            ->count(5)
            ->create([
                'evaluation_due_date' => today()
                    ->addDays(5)
                    ->format('Y-m-d')
            ]);
        $response = $this->get(
            route('results.index', [
                'evaluation_date_from' => today()->format('Y-m-d'),
                'evaluation_date_to' => today()
                    ->addDay()
                    ->format('Y-m-d')
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath(
                'data.0.evaluation_due_date',
                today()
                    ->addDay()
                    ->format('Y-m-d')
            );
    }

    /**
     * @test
     */
    public function itCheckThatResultCanBeStored(): void
    {
        Storage::fake();
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $assignment = StudentAssignment::factory()->create();
        $response = $this->post(route('results.store'), [
            'student_id' => $student->id,
            'assignment_id' => $assignment->id,
            'plagiarism_result' => 99,
            'plagiarism_result_file' => 'https://google.com',
            'submitted_file' => 'https://google.com/files',
            'total_marks' => 10
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.result'));
        $this->assertDatabaseCount('results', 1);
        $this->assertDatabaseCount(
            'result_exercise_scores',
            $assignment->number_of_exercises
        );
        $this->assertEquals(
            'Result created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            $student->id,
            $response->json('data.result.student.id')
        );
        $this->assertEquals(
            today()->format('Y-m-d'),
            $response->json('data.result.submitted_date')
        );
        $this->assertEquals(
            today()
                ->addDays(7)
                ->format('Y-m-d'),
            $response->json('data.result.evaluation_due_date')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatResultCanBeUpdated(): void
    {
        Storage::fake();
        Sanctum::actingAs($user = User::factory()->create());
        $result = Result::factory()
            ->hasResultExerciseScores([
                'serial_number' => 1
            ])
            ->hasResultExerciseScores([
                'serial_number' => 2
            ])
            ->hasResultExerciseScores([
                'serial_number' => 3
            ])
            ->hasResultExerciseScores([
                'serial_number' => 4
            ])
            ->create();
        $response = $this->post(route('results.update', $result->id), [
            'scores' => [
                ['serial_number' => 1, 'obtain_marks' => 9],
                ['serial_number' => 2, 'obtain_marks' => 7],
                ['serial_number' => 3, 'obtain_marks' => 8],
                ['serial_number' => 4, 'obtain_marks' => 6]
            ],
            'waive_marks' => 1,
            '_method' => 'PUT',
            'feedback_file' => UploadedFile::fake()->create('file.pdf')
        ]);

        $response->assertOk();
        $this->assertNotNull($response->json('data.result'));
        Storage::disk()->assertExists('/result/feedback/files');
        $this->assertEquals(
            'Result updated successfully',
            $response->json('message')
        );
        $this->assertEquals(
            9,
            $response->json('data.result.result_scores.0.obtain_marks')
        );
        $this->assertEquals(
            7,
            $response->json('data.result.result_scores.1.obtain_marks')
        );
        $this->assertEquals(
            8,
            $response->json('data.result.result_scores.2.obtain_marks')
        );
        $this->assertEquals(
            6,
            $response->json('data.result.result_scores.3.obtain_marks')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheResultIsNotFoundTheResponseIs404(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $response = $this->put(route('results.update', 45678), []);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksGetEvaluatorPendingDetails(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(5)
            ->create([
                'evaluator_id' => $user->id
            ]);
        $response = $this->get(
            route('results.get-evaluator-pending-details', $user->id)
        );
        $response->assertOk();
    }

    /**
     * @test
     */
    public function itChecksGetAllEvaluatorDetails(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $course = Course::factory()->create();

        CourseEvaluatorMapping::factory()
            ->count(5)
            ->create([
                'course_id' => $course->id
            ]);
        $response = $this->get(
            route('results.get-all-evaluator-details', $course->id)
        );

        $response->assertOk();
        $response->assertJsonCount(6, 'data');
    }

    /**
     * @test
     */
    public function itChecksAssignEvaluatorSingle(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $user2 = Sanctum::actingAs(User::factory()->create());

        $result = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);
        $response = $this->post(
            route('results.assign-evaluator-single', $result->id),
            [
                'evaluator_id' => $user2->id
            ]
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itChecksAssignEvaluatorRoundRobin(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $user2 = Sanctum::actingAs(User::factory()->create());
        $user3 = Sanctum::actingAs(User::factory()->create());

        $result1 = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);
        $result2 = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);
        $result3 = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);
        $result4 = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);
        $result5 = Result::factory()->create([
            'evaluator_id' => $user->id
        ]);

        $response = $this->post(route('results.assign-evaluator-round-robin'), [
            'evaluator_id' => [$user2->id, $user3->id],
            'result_id' => [
                $result1->id,
                $result2->id,
                $result3->id,
                $result4->id,
                $result5->id
            ]
        ]);
        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itChecksAddToFeaturedListWorksOrNot(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $result = Result::factory()->create();

        $response = $this->get(
            route('results.add-featured-assignment', $result->id)
        );

        $response->assertOk();
        $response->assertJsonCount(9, 'data');
    }

    /**
     * @test
     */
    public function itChecksRemoveFromFeaturedListWorksOrNot(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $result = Result::factory()->create();

        $this->get(route('results.add-featured-assignment', $result->id));

        $response = $this->get(
            route('results.remove-featured-assignment', $result->id)
        );

        $response->assertOk();
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(true, $response->json('data'));
    }
}
