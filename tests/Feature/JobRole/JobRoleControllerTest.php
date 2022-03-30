<?php

namespace Tests\Feature\JobRole;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\JobRole\Entities\JobRole;
use Tests\TestCase;

class JobRoleControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatJobRolesSearchWorking(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        JobRole::factory()->create([
            'title' => 'evaluator',
            'created_by' => $user->id
        ]);
        JobRole::factory()->create([
            'title' => 'mentor',
            'created_by' => $user->id
        ]);
        JobRole::factory()->create([
            'title' => 'mentor1',
            'created_by' => $user->id
        ]);
        JobRole::factory()->create([
            'title' => 'freelancer',
            'created_by' => $user->id
        ]);
        $response = $this->get(route('job-roles.search', ['search' => 'me']));
        $response->assertOk()->assertJsonCount(2, 'data');
    }
}
