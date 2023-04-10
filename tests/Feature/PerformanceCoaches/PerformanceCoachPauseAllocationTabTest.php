<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Role\Entities\Role;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class PerformanceCoachPauseAllocationTabTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function when_some_student_is_paused_it_should_return_correct_value_in_the_meta_response_for_pc_details_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc-details.user.allocation', [
                'user' => $user->id
            ])
        );

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_it_should_return_correct_value_in_the_meta_response_for_pc_dashboard_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(route('pc_dashboard_allocation'));

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_and_api_is_filtered_with_pauseAllocation_it_should_return_correct_value_in_the_meta_response_for_pc_details_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])
            ->for(Student::factory(['status' => Student::ACTIVE]))
            ->count(4)
            ->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc-details.user.allocation', [
                'user' => $user->id,
                'allocationType' => 'pauseAllocation'
            ])
        );

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_and_api_is_filtered_with_pauseAllocation_it_should_return_correct_value_in_the_meta_response_for_pc_dashboard_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])
            ->for(Student::factory(['status' => Student::ACTIVE]))
            ->count(4)
            ->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc_dashboard_allocation', [
                'allocationType' => 'pauseAllocation'
            ])
        );

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_and_api_is_filtered_with_pauseAllocation_it_should_return_correct_value_in_the_data_response_for_pc_details_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])
            ->for(Student::factory(['status' => Student::ACTIVE]))
            ->count(4)
            ->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc-details.user.allocation', [
                'user' => $user->id,
                'allocationType' => 'pauseAllocation'
            ])
        );

        $response->assertOk();
        // check the response data count is 1
        $this->assertCount(1, $response->json('data'));
        // check the email of the data first object is equal to the student created
        $this->assertEquals(
            $student->email,
            $response->json('data')[0]['email']
        );
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_and_api_is_filtered_with_pauseAllocation_it_should_return_correct_value_in_the_data_response_for_pc_dashboard_allocation_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])
            ->for(Student::factory(['status' => Student::ACTIVE]))
            ->count(4)
            ->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id,
            'student_id' => $student->id
        ])->create();

        $response = $this->get(
            route('pc_dashboard_allocation', [
                'allocationType' => 'pauseAllocation'
            ])
        );

        $response->assertOk();
        // check the response data count is 1
        $this->assertCount(1, $response->json('data'));
        // check the email of the data first object is equal to the student created
        $this->assertEquals(
            $student->email,
            $response->json('data')[0]['email']
        );
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_it_should_return_correct_value_in_the_meta_response_for_pc_details_call_schedule_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc-details.user.callSchedule', [
                'user' => $user->id
            ])
        );

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }

    /**
     * @test
     */
    public function when_some_student_is_paused_it_should_return_correct_value_in_the_meta_response_for_pc_dashboard_call_schedule_api(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        Sanctum::actingAs($user);

        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE,
            'student_id' => $student->id
        ])->create();

        PerformanceCoachStartAndPause::factory([
            'status' =>
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
            'pause_approved_on' => now(),
            'pause_approved_by' => $user->id
        ])
            ->for($student)
            ->create();

        $response = $this->get(
            route('pc_dashboard_call_schedule', ['callType' => 'upcoming'])
        );

        $response->assertOk();
        $this->assertEquals(1, $response->json('meta.pauseAllocation'));
    }
}
