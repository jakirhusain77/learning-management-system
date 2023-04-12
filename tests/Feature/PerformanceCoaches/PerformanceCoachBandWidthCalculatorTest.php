<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Role\Entities\Role;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class PerformanceCoachBandWidthCalculatorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_it_should_return_correct_value(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        User::factory(['status' => User::USER_APPROVED])
            ->count(5)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $user2 = User::factory(['status' => User::USER_APPROVED])->create();
        $user2->assignRole('Performance Coach');
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 30
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_OVER_BURDENED,
            $response->json('data')[0]['overburdened']
        );
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_OVER_BURDENED,
            $response->json('meta.pcOverburdened')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_optimalAllocation_should_return_correct_value_in_the_meta(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        User::factory(['status' => User::USER_APPROVED])
            ->count(5)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $user2 = User::factory(['status' => User::USER_APPROVED])->create();
        $user2->assignRole('Performance Coach');
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 40
            ])
        );

        $response->assertOk();
        $this->assertEquals(4, $response->json('meta.optimalAllocation.call'));
        $this->assertEquals(
            2,
            $response->json('meta.optimalAllocation.student')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_availableAllocationAsStudent_value_should_be_correct(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        User::factory(['status' => User::USER_APPROVED])
            ->count(1)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 40
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            2,
            $response->json('data.1.availableAllocationAsStudent')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_availableAllocationAsCall_value_should_be_correct(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        User::factory(['status' => User::USER_APPROVED])
            ->count(1)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 40
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            null,
            $response->json('data.1.availableAllocationAsCall')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_revokeAllocation_value_should_be_correct(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        User::factory(['status' => User::USER_APPROVED])
            ->count(1)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 40
            ])
        );

        $response->assertOk();
        $this->assertEquals(6, $response->json('data.1.revokeAllocation'));
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_not_over_burdened_revokeAllocationAsStudent_value_should_be_correct(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $student = Student::factory(['status' => Student::ACTIVE])->create();
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'student_id' => $student->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])->create();
        PerformanceCoachStudents::factory([
            'performance_coach_id' => $user->id,
            'status' => PerformanceCoachStudents::ACTIVE
        ])
            ->has(Student::factory(['status' => Student::ACTIVE]), 'student')
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->for($student)
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 20
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            1,
            $response->json('data.0.revokeAllocationAsStudent')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_overBurdened_the_other_performance_coach_should_return_correct_value(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        User::factory(['status' => User::USER_APPROVED])
            ->count(5)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $user2 = User::factory(['status' => User::USER_APPROVED])->create();
        $user2->assignRole('Performance Coach');
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 10
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_NOT_CHECKED,
            $response->json('data')[2]['overburdened']
        );
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_OVER_BURDENED,
            $response->json('meta.pcOverburdened')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_have_not_overBurdened_it_should_return_correct_value(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        User::factory(['status' => User::USER_APPROVED])
            ->count(5)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        $user2 = User::factory(['status' => User::USER_APPROVED])->create();
        $user2->assignRole('Performance Coach');
        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(10)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 300
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_NOT_OVER_BURDENED,
            $response->json('data')[0]['overburdened']
        );
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_NOT_OVER_BURDENED,
            $response->json('meta.pcOverburdened')
        );
    }

    /**
     * @test
     */
    public function when_the_performance_coaches_array_is_not_passed_as_query_parameter_it_should_return_correct_value(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        User::factory(['status' => User::USER_APPROVED])
            ->count(2)
            ->create()
            ->each(fn($user) => $user->assignRole('Performance Coach'));
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'upcomingCallWeeklyRange' => 2,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 300
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_NOT_CHECKED,
            $response->json('data')[0]['overburdened']
        );
        $this->assertEquals(
            User::USER_PERFORMANCE_COACH_NOT_CHECKED,
            $response->json('meta.pcOverburdened')
        );
    }

    /**
     * @test
     */
    public function check_performance_coaches_array_validation_is_working(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'upcomingCallWeeklyRange' => 2,
                'pcId' => 'test'
            ])
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pcId'], 'data.errors');
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function check_performance_coaches_array_values_validation_is_working(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'upcomingCallWeeklyRange' => 2,
                'pcId' => ['test']
            ])
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pcId.0'], 'data.errors');
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function check_upcomingCallDaysRange_validation_is_working(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'upcomingCallWeeklyRange' => 'test' // correct value should be integer
            ])
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(
                ['upcomingCallWeeklyRange'],
                'data.errors'
            );
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function check_dailyTotalCallDuration_validation_is_working(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'dailyTotalCallDuration' => 'test' // correct value should be integer
            ])
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(
                ['dailyTotalCallDuration'],
                'data.errors'
            );
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function check_eachCallDuration_validation_is_working(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'eachCallDuration' => 'test' // correct value should be integer
            ])
        );

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['eachCallDuration'], 'data.errors');
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function when_upcomingCallDaysRange_is_not_passed_and_performance_coaches_array_is_passed_it_should_response_in_error(): void
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id]
            ])
        );

        $response->assertStatus(422);
        $this->assertEquals(
            'Please select a range to view upcoming calls for',
            $response->json('message')
        );
        $this->assertEquals('error', $response->json('status'));
    }
}
