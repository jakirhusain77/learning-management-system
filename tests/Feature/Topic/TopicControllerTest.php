<?php

namespace Tests\Feature\Topic;

use App\Models\User;
use Database\Seeders\TopicSeeder;
use Laravel\Sanctum\Sanctum;
use Modules\Topic\Entities\Topic;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TopicControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllTopicsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Topic::factory()->count(10)->create();
        $response = $this->get(route('topics.index'));
        $response->assertOk();
        $response->assertJsonCount(10, 'data');
        $this->assertEquals(10, $response->json('meta.total'));
        $this->assertDatabaseCount('topics', 10);
    }
}
