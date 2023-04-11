<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallOutcome;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class PerformanceCoachAllocationListingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function performance_coaching_status_filter_is_working_when_filtered_with_paused(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Student::factory(3)->create();
        $student = Student::factory()
            ->has(
                Enrollment::factory([
                    'status' => Enrollment::ACTIVE,
                    'package_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null
                ]),
                'enrollments'
            )
            ->create();
        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ])
            ->for($student)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coach.allocation', [
                'performanceCoachingStatus' => [
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
                ]
            ])
        );

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function performance_coaching_status_filter_is_working_when_filtered_with_request_for_pause(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Student::factory(3)->create();
        $student = Student::factory()
            ->has(
                Enrollment::factory([
                    'status' => Enrollment::ACTIVE,
                    'package_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null
                ]),
                'enrollments'
            )
            ->create();
        PerformanceCoachStartAndPause::factory([
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ])
            ->for($student)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coach.allocation', [
                'performanceCoachingStatus' => [
                    PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
                ]
            ])
        );

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function performance_coaching_status_filter_is_working_when_filtered_with_request_for_resume(): void
    {
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Student::factory(3)->create();
        $student = Student::factory()
            ->has(
                Enrollment::factory([
                    'status' => Enrollment::ACTIVE,
                    'package_id' => null,
                    'bootcamp_id' => null,
                    'bootcamp_name' => null
                ]),
                'enrollments'
            )
            ->create();
        PerformanceCoachStartAndPause::factory([
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ])
            ->for($student)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coach.allocation', [
                'performanceCoachingStatus' => [
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                ]
            ])
        );

        $response->assertOk()->assertJsonCount(1, 'data');
    }
}
