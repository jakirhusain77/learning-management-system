<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\Role\Entities\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PerformanceCoachControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function test_when_the_performance_coaches_have_overBurdened_it_should_return_correct_value(): void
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
            ->count(30)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(30)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallDaysRange' => 7,
                'eachCallDuration' => 10,
                'dailyTotalCallDuration' => 10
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
    public function test_when_the_performance_coaches_have_overBurdened_the_other_performance_coach_should_return_correct_value(): void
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
            ->count(30)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(30)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallDaysRange' => 7,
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
            ->count(30)
            ->create();

        PerformanceCoachCallSchedule::factory([
            'performance_coach_id' => $user2->id,
            'call_initiated_on' => null,
            'overdue_on' => today()->addDays(5),
            'due_on' => today()
        ])
            ->count(30)
            ->create();
        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance_coach.coach_list_details', [
                'pcId' => [$user->id, $user2->id],
                'upcomingCallDaysRange' => 7,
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
                'upcomingCallDaysRange' => 7,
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
}
