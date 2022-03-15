<?php

namespace Tests\Feature\Results;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Result\Entities\Result;
use Tests\TestCase;

class ResultControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllResultsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Result::factory()
            ->count(20)
            ->create();
        $response = $this->get(route('results.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itCheckThatResultCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->post(route('results.store'), []);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.result'));
        $response->assertJsonCount(2, 'data.result.courses');
        $this->assertEquals(
            'Result is created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatResultCanBeUpdated(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $result = Result::factory()->create();
        $response = $this->put(route('results.update', $result->id), []);
        $response->assertOk();
        $response->assertJsonCount(2, 'data.result.courses');
        $this->assertNotNull($response->json('data.result'));
        $this->assertEquals('Test Result', $response->json('data.result.name'));
        $this->assertEquals(15, $response->json('data.result.duration_days'));
        $this->assertEquals(
            'Result updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheResultIsNotFoundTheResponseIs404(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $response = $this->put(route('results.update', 45678), [
            'name' => 'Test Result',
            'duration_days' => 15
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Result Not Found', $response->json('message'));
    }
}
