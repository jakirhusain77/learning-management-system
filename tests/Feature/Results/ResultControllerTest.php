<?php

namespace Tests\Feature\Results;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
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
            ->count(20)
            ->create();
        $response = $this->get(route('results.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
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
            'submitted_file' => UploadedFile::fake()->create('file.pdf')
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.result'));
        Storage::disk()->assertExists('/assignments/files');
        $this->assertDatabaseCount('results', 1);
        $this->assertDatabaseCount(
            'result_exercise_scores',
            $assignment->number_Of_exercises
        );
        $this->assertEquals(
            'Result created successfully',
            $response->json('message')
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
                ['serial_number' => 1, 'obtain_marks' => 1],
                ['serial_number' => 2, 'obtain_marks' => 2],
                ['serial_number' => 3, 'obtain_marks' => 3],
                ['serial_number' => 4, 'obtain_marks' => 4]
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
            1,
            $response->json('data.result.result_scores.0.obtain_marks')
        );
        $this->assertEquals(
            2,
            $response->json('data.result.result_scores.1.obtain_marks')
        );
        $this->assertEquals(
            3,
            $response->json('data.result.result_scores.2.obtain_marks')
        );
        $this->assertEquals(
            4,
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
        $response = $this->post(route('results.update', 45678), [
            'scores' => [
                ['serial_number' => 1, 'obtain_marks' => 1],
                ['serial_number' => 2, 'obtain_marks' => 2],
                ['serial_number' => 3, 'obtain_marks' => 3],
                ['serial_number' => 4, 'obtain_marks' => 4]
            ],
            'waive_marks' => 1,
            '_method' => 'PUT',
            'feedback_file' => UploadedFile::fake()->create('file.pdf')
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Result Not Found', $response->json('message'));
    }
}
