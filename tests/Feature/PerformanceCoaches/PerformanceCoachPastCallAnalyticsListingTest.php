<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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
                'columnName' => 'Skipped Calls',
                'value' => 0,
                'scssClass' => 'col-6'
            ]);
    }
}
