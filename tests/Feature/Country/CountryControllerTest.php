<?php

namespace Tests\Feature\Country;

use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CountryControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksCountriesListIsWorking(): void
    {
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->get(route('countries.search'));
        $response->assertOk()->assertJsonCount(21, 'data');
    }

    /**
     * @test
     */
    public function itChecksCountriesListSearchIsWorking(): void
    {
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->get(route('countries.search', ['search' => 'pk']));
        $response->assertOk()->assertJsonCount(2, 'data');
    }

    /**
     * @test
     */
    public function itChecksGetAllCountriesListIsWorking(): void
    {
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $response = $this->get(route('countries.index'));
        $response->assertOk()->assertJsonCount(239, 'data');
    }
}
