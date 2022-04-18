<?php

namespace Tests\Feature\State;

use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StateControllerTest extends TestCase
{
    use RefreshDatabase;
    /**
     * @test
     */
    public function itChecksGetAllStatesListIsWorking(): void
    {
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        app(DatabaseSeeder::class)->call(StateSeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->get(route('states.index'));
        $response->assertOk()->assertJsonCount(36, 'data');
    }

    /**
     * @test
     */
    public function itChecksStatesListSearchIsWorking(): void
    {
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        app(DatabaseSeeder::class)->call(StateSeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->get(route('states.search', ['search' => 'west']));
        $response->assertOk()->assertJsonCount(1, 'data');
    }
}
