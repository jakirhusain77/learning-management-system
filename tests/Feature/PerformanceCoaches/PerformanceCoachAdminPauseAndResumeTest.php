<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallOutcome;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class PerformanceCoachAdminPauseAndResumeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function when_the_student_did_not_requested_for_performance_coaching_pause_then_it_should_return_an_error(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        $response = $this->patch(
            route('admin.performance-coaching.update.status', [
                'student' => $student->id
            ])
        );

        $response->assertOk()->assertJson([
            'message' =>
                'Student did not requested for pausing performance coaching.'
        ]);
    }

    /**
     * @test
     */
    public function when_the_student_did_not_requested_for_performance_coaching_resume_then_it_should_return_an_error(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        $response = $this->patch(
            route('admin.performance-coaching.update.status', [
                'student' => $student->id,
                'pcId' => $user->id
            ])
        );

        $response->assertOk()->assertJson([
            'message' =>
                'Student did not requested for resuming performance coaching.'
        ]);
    }

    /**
     * @test
     */
    public function when_the_student_requested_for_performance_coaching_pause_and_admin_approved_it_then_all_the_calculation_is_correct(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Sanctum::actingAs($user);
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        PerformanceCoachStudents::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])->create();

        // create 2 onSchedule calls and 1 missed call and 9 upcoming calls
        PerformanceCoachCallSchedule::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'call_initiated_on' => now()->subDays(3),
            'overdue_on' => now()->subDay(),
            'due_on' => now()->subDays(3),
            'call_duration' => 10,
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
        ])
            ->count(2)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'call_initiated_on' => null,
            'overdue_on' => now()->subDay(),
            'due_on' => now()->subDays(3),
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
        ])
            ->count(2)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'call_initiated_on' => null,
            'overdue_on' => now()->addDays(9),
            'due_on' => now()->addDay(),
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
        ])
            ->count(8)
            ->create();

        // create a performance coach start and pause request
        PerformanceCoachStartAndPause::factory([
            'student_id' => $student->id,
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE,
            'pause_request_on' => now()
        ])->create();

        $response = $this->patch(
            route('admin.performance-coaching.update.status', [
                'student' => $student->id
            ])
        );

        $response->assertOk()->assertJson([
            'message' => 'Student paused successfully'
        ]);

        // check the performance coach start and pause request status is updated
        $this->assertDatabaseHas('performance_coach_start_and_pauses', [
            'student_id' => $student->id,
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_by' => $user->id
        ]);

        // check the 2 performance coach missed calls are updated
        $this->assertDatabaseHas('performance_coach_call_schedules', [
            'student_id' => $student->id,
            'is_update_able' =>
                PerformanceCoachCallSchedule::IS_NOT_UPDATE_ABLE,
            'call_initiated_on' => null
        ]);

        // check the total performance coach calls count is 4
        $this->assertEquals(
            4,
            PerformanceCoachCallSchedule::where(
                'student_id',
                $student->id
            )->count()
        );
    }

    /**
     * @test
     */
    public function when_the_student_requested_for_performance_coaching_resume_and_admin_approved_it_then_all_the_calculation_is_correct(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Sanctum::actingAs($user);
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        PerformanceCoachStudents::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])->create();

        // create 2 onSchedule calls and 1 missed call and 9 upcoming calls
        PerformanceCoachCallSchedule::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'call_initiated_on' => now()->addDays(2),
            'overdue_on' => now()->addDays(7),
            'due_on' => now()->addDays(2),
            'call_duration' => 10,
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
        ])
            ->has(PerformanceCoachCallOutcome::factory(), 'callOutcome')
            ->count(2)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'student_id' => $student->id,
            'performance_coach_id' => $user->id,
            'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
            'status' => PerformanceCoachCallSchedule::ACTIVE,
            'call_initiated_on' => null,
            'overdue_on' => now()->addDays(7),
            'due_on' => now()->addDay(),
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
        ])
            ->has(PerformanceCoachCallOutcome::factory(), 'callOutcome')
            ->count(2)
            ->create();

        // create a performance coach start and pause request
        PerformanceCoachStartAndPause::factory([
            'student_id' => $student->id,
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_RESUME,
            'pause_request_on' => now(),
            'pause_approved_by' => $user->id,
            'pause_approved_on' => now(),
            'resume_request_on' => now()
        ])->create();

        $response = $this->patch(
            route('admin.performance-coaching.update.status', [
                'student' => $student->id,
                'pcId' => $user->id
            ])
        );

        $response->assertOk()->assertJson([
            'message' => 'Student resumed successfully.'
        ]);

        // check the performance coach start and pause request status is updated
        $this->assertDatabaseHas('performance_coach_start_and_pauses', [
            'student_id' => $student->id,
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_RESUME_APPROVED_BY_ADMIN,
            'resume_approved_by' => $user->id
        ]);
        // check the total performance coach calls count is 4
        $this->assertEquals(
            12,
            PerformanceCoachCallSchedule::where(
                'student_id',
                $student->id
            )->count()
        );
    }
}
