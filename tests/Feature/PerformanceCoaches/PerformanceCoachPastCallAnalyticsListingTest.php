<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
use Modules\Role\Entities\Role;
use Tests\TestCase;

class PerformanceCoachPastCallAnalyticsListingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_listing_return_correct_response_structure_for_missed_call_type()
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
            route('performance-coaching.call-analytics', [
                'callType' => 'missed',
                'duration' => 7
            ])
        );

        // check response has a columns key in data
        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'columns' => [
                            '*' => ['columnName', 'value', 'scssClass']
                        ]
                    ]
                ]
            ])
            ->assertJsonFragment([
                'columnName' => 'Performance Coach',
                'value' => $user->full_name,
                'scssClass' => 'col-6'
            ])
            ->assertJsonFragment([
                'columnName' => 'Missed Calls',
                'value' => 0,
                'scssClass' => 'col-6'
            ])
            ->assertJsonFragment([
                'columnName' => 'Slipped Calls',
                'value' => 0,
                'scssClass' => 'col-6'
            ]);
    }

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_listing_return_correct_response_structure_for_on_schedule_call_type()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);

        $user = User::factory(['status' => User::USER_APPROVED])->create();
        $user->assignRole('Performance Coach');

        // create two performance coach categories
        $performanceCoachCategory1 = PerformanceCoachCategory::factory([
            'name' => 'Test category 1'
        ])->create();
        $performanceCoachCategory2 = PerformanceCoachCategory::factory([
            'name' => 'Test category 2'
        ])->create();

        Sanctum::actingAs($user);

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'onSchedule',
                'duration' => 7
            ])
        );

        // check response has a columns key in data
        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'columns' => [
                            '*' => ['columnName', 'value', 'scssClass']
                        ]
                    ]
                ]
            ])
            ->assertJsonFragment([
                'columnName' => 'Performance Coach',
                'value' => $user->full_name,
                'scssClass' => 'col-6'
            ])
            ->assertJsonFragment([
                'columnName' => $performanceCoachCategory1->name,
                'value' => '0/0',
                'scssClass' => 'col-6'
            ])
            ->assertJsonFragment([
                'columnName' => $performanceCoachCategory2->name,
                'value' => '0/0',
                'scssClass' => 'col-6'
            ]);
    }

    /**
     * @test
     */
    public function performance_coach_past_call_analytics_listing_api_pagination_is_working_properly()
    {
        Role::create([
            'status' => 1,
            'name' => 'Performance Coach',
            'guard_name' => 'sanctum'
        ]);
        // create 20 Users and assign Performance Coach role using the each method
        User::factory(['status' => User::USER_APPROVED])
            ->count(20)
            ->create()
            ->each(function ($user) {
                $user->assignRole('Performance Coach');
            });

        Sanctum::actingAs(User::query()->first());

        $response = $this->get(
            route('performance-coaching.call-analytics', [
                'callType' => 'onSchedule',
                'duration' => 7,
                'rows' => 10,
                'cursor' => 2
            ])
        );

        // Assert that the response status code is 200 (OK)
        $response->assertStatus(200);

        // Assert that the response JSON data contains the correct number of records
        $response->assertJsonCount(10, 'data');

        // Assert that the response JSON data contains the correct total number of records
        $response->assertJson(['meta' => ['total' => 20]]);

        // Assert that the response JSON data contains the correct pagination information
        $response->assertJson([
            'links' => [
                'first' => route('performance-coaching.call-analytics', [
                    'cursor' => 1
                ]),
                'last' => route('performance-coaching.call-analytics', [
                    'cursor' => 2
                ]),
                'prev' => route('performance-coaching.call-analytics', [
                    'cursor' => 1
                ]),
                'next' => null
            ],
            'meta' => [
                'current_page' => 2,
                'from' => 11,
                'last_page' => 2,
                'path' => route('performance-coaching.call-analytics'),
                'per_page' => 10,
                'to' => 20,
                'total' => 20,
                'range' => ['from' => 11, 'to' => 20, 'total' => 20]
            ]
        ]);
    }
}
