<?php

namespace Tests\Feature\CourseCompletionMaster;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseCompletionMaster\Emails\CourseCompletionEmail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Tests\TestCase;

class CourseCompletionMasterControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksCsatFormFetchWithCourseFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $course = Course::factory()->create();
        Enrollment::factory()
            ->count(5)
            ->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'status' => 1,
            'current_percent' => 96.0
        ]);

        $response = $this->get(
            route('course-completion-master.index', [
                'course_id' => [$course->id]
            ])
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itChecksThatEmailIsSentForCourseCompletion(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Mail::fake();
        $result = Result::factory()->create();
        $response = $this->post(
            route('course-completion-master.send-email', [
                'result' => $result->id,
                'mail_body' =>
                    '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp; &nbsp; &nbsp; &nbsp;&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>'
            ])
        );

        $response->assertOk();
        Mail::assertQueued(CourseCompletionEmail::class);
        $this->assertEquals(
            'Email sent to student',
            $response->json('message')
        );
    }
}
