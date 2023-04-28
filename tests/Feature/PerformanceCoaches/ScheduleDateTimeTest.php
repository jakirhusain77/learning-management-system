<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\Student\Entities\Student;

class ScheduleDateTimeTest extends TestCase
{
     // use RefreshDatabase;
    public function test_schedule_date_time()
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