<?php

namespace Tests\Feature\ProjectManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\ProjectManagement\Entities\Project;
use Modules\Result\Entities\Result;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllProjectInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('projects.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
    }
}
