<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
use Modules\Role\Entities\Role;
use Tests\TestCase;

class PerformanceCoachPastCallAnalyticsFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_missed_call_type_filter_is_working_fine()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        $user = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory()
                    ->missedCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory()
                    ->slippedCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->create();
        $user->assignRole('Performance Coach');

        $user2 = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory()
                    ->missedCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory()
                    ->slippedCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->create();
        $user2->assignRole('Performance Coach');

        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'missed',
                'duration' => 7
            ])
        );

        $response->assertOk();
        // check the data.0.columns.0.columnName is equal to Performance Coach
        $this->assertEquals(
            'Performance Coach',
            $response->json('data.0.columns.0.columnName')
        );
        // check the data.0.columns.0.value is equal to $user->full_name
        $this->assertEquals(
            $user->full_name,
            $response->json('data.0.columns.0.value')
        );

        // check the data.0.columns.1.columnName is equal to Missed Calls
        $this->assertEquals(
            'Missed Calls',
            $response->json('data.0.columns.1.columnName')
        );

        // check the data.0.columns.1.value is equal to $user missed calls count
        $this->assertEquals(2, $response->json('data.0.columns.1.value'));

        // check the data.0.columns.1.columnName is equal to Slipped Calls
        $this->assertEquals(
            'Slipped Calls',
            $response->json('data.0.columns.2.columnName')
        );

        // check the data.0.columns.1.value is equal to $user slipped calls count
        $this->assertEquals(2, $response->json('data.0.columns.2.value'));

        // check the data.1.columns.0.columnName is equal to Performance Coach
        $this->assertEquals(
            'Performance Coach',
            $response->json('data.1.columns.0.columnName')
        );
        // check the data.1.columns.0.value is equal to $user->full_name
        $this->assertEquals(
            $user2->full_name,
            $response->json('data.1.columns.0.value')
        );

        // check the data.1.columns.1.columnName is equal to Missed Calls
        $this->assertEquals(
            'Missed Calls',
            $response->json('data.1.columns.1.columnName')
        );

        // check the data.1.columns.1.value is equal to $user2 missed calls count
        $this->assertEquals(2, $response->json('data.1.columns.1.value'));

        // check the data.1.columns.1.columnName is equal to Slipped Calls
        $this->assertEquals(
            'Slipped Calls',
            $response->json('data.1.columns.2.columnName')
        );

        // check the data.1.columns.1.value is equal to $user2 slipped calls count
        $this->assertEquals(2, $response->json('data.1.columns.2.value'));
    }

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_on_schedule_call_type_filter_is_working_fine()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        // create 3 performance coach categories
        $PerformanceCoachCategory1 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 1']
        );
        $PerformanceCoachCategory2 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 2']
        );
        $PerformanceCoachCategory3 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 3']
        );

        $user = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 34])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall(),
                'pcAllocatedCalls'
            )
            ->create();
        $user->assignRole('Performance Coach');

        $user2 = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 18])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(3),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 78])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->create();
        $user2->assignRole('Performance Coach');

        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'onSchedule',
                'duration' => 360
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            'Performance Coach',
            $response->json('data.0.columns.0.columnName')
        );
        $this->assertEquals(
            $user->full_name,
            $response->json('data.0.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.0.columns.1.columnName')
        );
        $this->assertEquals(
            '2/14.00',
            $response->json('data.0.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.0.columns.2.columnName')
        );
        $this->assertEquals(
            '4/34.00',
            $response->json('data.0.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.0.columns.3.columnName')
        );
        $this->assertEquals(
            '1/67.00',
            $response->json('data.0.columns.3.value')
        );

        $this->assertEquals(
            'Performance Coach',
            $response->json('data.1.columns.0.columnName')
        );
        $this->assertEquals(
            $user2->full_name,
            $response->json('data.1.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.1.columns.1.columnName')
        );
        $this->assertEquals(
            '3/18.00',
            $response->json('data.1.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.1.columns.2.columnName')
        );
        $this->assertEquals(
            '2/78.00',
            $response->json('data.1.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.1.columns.3.columnName')
        );
        $this->assertEquals(
            '4/67.00',
            $response->json('data.1.columns.3.value')
        );
    }

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_on_schedule_call_type_filter_is_working_with_duration_filter()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        // create 3 performance coach categories
        $PerformanceCoachCategory1 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 1']
        );
        $PerformanceCoachCategory2 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 2']
        );
        $PerformanceCoachCategory3 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 3']
        );

        $user = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall(today()->subDays(10), today()->subDays(8))
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 34])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall(),
                'pcAllocatedCalls'
            )
            ->create();
        $user->assignRole('Performance Coach');

        $user2 = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 18])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(3),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall(today()->subDays(10), today()->subDays(8))
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 78])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->create();
        $user2->assignRole('Performance Coach');

        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'onSchedule',
                'duration' => 7
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            'Performance Coach',
            $response->json('data.0.columns.0.columnName')
        );
        $this->assertEquals(
            $user->full_name,
            $response->json('data.0.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.0.columns.1.columnName')
        );
        $this->assertEquals(
            '2/14.00',
            $response->json('data.0.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.0.columns.2.columnName')
        );
        $this->assertEquals(
            '4/34.00',
            $response->json('data.0.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.0.columns.3.columnName')
        );
        $this->assertEquals(
            '1/67.00',
            $response->json('data.0.columns.3.value')
        );

        $this->assertEquals(
            'Performance Coach',
            $response->json('data.1.columns.0.columnName')
        );
        $this->assertEquals(
            $user2->full_name,
            $response->json('data.1.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.1.columns.1.columnName')
        );
        $this->assertEquals(
            '3/18.00',
            $response->json('data.1.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.1.columns.2.columnName')
        );
        $this->assertEquals(
            '2/78.00',
            $response->json('data.1.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.1.columns.3.columnName')
        );
        $this->assertEquals(
            '4/67.00',
            $response->json('data.1.columns.3.value')
        );
    }

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_on_schedule_call_type_filter_is_working_with_duration_date_range_filter()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        // create 3 performance coach categories
        $PerformanceCoachCategory1 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 1']
        );
        $PerformanceCoachCategory2 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 2']
        );
        $PerformanceCoachCategory3 = PerformanceCoachCategory::factory()->create(
            ['name' => 'Category 3']
        );

        $user = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall(today()->subDays(10), today()->subDays(8))
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 34])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall(),
                'pcAllocatedCalls'
            )
            ->create();
        $user->assignRole('Performance Coach');

        $user2 = User::factory(['status' => User::USER_APPROVED])
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 18])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall()
                    ->count(3),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 14])
                    ->for($PerformanceCoachCategory1, 'category')
                    ->onScheduleCall(today()->subDays(10), today()->subDays(8))
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 78])
                    ->for($PerformanceCoachCategory2, 'category')
                    ->onScheduleCall()
                    ->count(2),
                'pcAllocatedCalls'
            )
            ->has(
                PerformanceCoachCallSchedule::factory(['call_duration' => 67])
                    ->for($PerformanceCoachCategory3, 'category')
                    ->onScheduleCall()
                    ->count(4),
                'pcAllocatedCalls'
            )
            ->create();
        $user2->assignRole('Performance Coach');

        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'onSchedule',
                'durationStartDate' => today()
                    ->subDays(7)
                    ->format('Y-m-d'),
                'durationEndDate' => today()->format('Y-m-d')
            ])
        );

        $response->assertOk();
        $this->assertEquals(
            'Performance Coach',
            $response->json('data.0.columns.0.columnName')
        );
        $this->assertEquals(
            $user->full_name,
            $response->json('data.0.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.0.columns.1.columnName')
        );
        $this->assertEquals(
            '2/14.00',
            $response->json('data.0.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.0.columns.2.columnName')
        );
        $this->assertEquals(
            '4/34.00',
            $response->json('data.0.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.0.columns.3.columnName')
        );
        $this->assertEquals(
            '1/67.00',
            $response->json('data.0.columns.3.value')
        );

        $this->assertEquals(
            'Performance Coach',
            $response->json('data.1.columns.0.columnName')
        );
        $this->assertEquals(
            $user2->full_name,
            $response->json('data.1.columns.0.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory1->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory1->name,
            $response->json('data.1.columns.1.columnName')
        );
        $this->assertEquals(
            '3/18.00',
            $response->json('data.1.columns.1.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory2->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory2->name,
            $response->json('data.1.columns.2.columnName')
        );
        $this->assertEquals(
            '2/78.00',
            $response->json('data.1.columns.2.value')
        );

        // check the first performance coach category name is equal to $PerformanceCoachCategory3->name and the average call duration is '2/14.00'
        $this->assertEquals(
            $PerformanceCoachCategory3->name,
            $response->json('data.1.columns.3.columnName')
        );
        $this->assertEquals(
            '4/67.00',
            $response->json('data.1.columns.3.value')
        );
    }
}
