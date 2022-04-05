<?php

namespace Tests\Feature\Packages;

use App\Models\User;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Tests\TestCase;

class PackagesControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllPackagesInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Package::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('packages.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('data.0.id'));
        $this->assertNotNull($response->json('data.0.name'));
        $this->assertNotNull($response->json('data.0.duration_days'));
        $this->assertNotNull($response->json('data.0.courses_count'));
        $this->assertNotNull($response->json('data.0.enrollments_count'));
        $this->assertNotNull($response->json('data.0.creator'));
        $this->assertEquals(5, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itSearchListOfPackages(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Package::factory()->create(['name' => 'Umair']);
        Package::factory()->create(['name' => 'Yasir Raza']);
        Package::factory()->create(['name' => 'Umair1']);
        Package::factory()->create(['name' => 'Masir Ali']);
        $response = $this->get(route('packages.index', ['search' => 'Umair']));
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itCheckThatPackageCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        $response = $this->post(route('packages.store'), [
            'name' => 'Test Package',
            'duration_days' => 15,
            'courses' => [$course->id, $course1->id]
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.package'));
        $response->assertJsonCount(2, 'data.package.courses');
        $this->assertNotNull($response->json('data.package.id'));
        $this->assertEquals(
            'Test Package',
            $response->json('data.package.name')
        );
        $this->assertEquals(15, $response->json('data.package.duration_days'));
        $this->assertNotNull($response->json('data.package.courses_count'));
        $this->assertNotNull($response->json('data.package.enrollments_count'));
        $this->assertNotNull($response->json('data.package.creator'));
        $this->assertEquals(
            'Package is created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatPackageCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        $this->seed(PackageSeeder::class);
        $package = Package::query()->first();
        $response = $this->put(route('packages.update', $package->id), [
            'name' => 'Test Package',
            'duration_days' => 15,
            'courses' => [$course->id, $course1->id]
        ]);
        $response->assertOk();
        $response->assertJsonCount(2, 'data.package.courses');
        $this->assertNotNull($response->json('data.package'));
        $this->assertEquals(
            'Test Package',
            $response->json('data.package.name')
        );
        $this->assertEquals(15, $response->json('data.package.duration_days'));
        $this->assertEquals(
            'Package updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenThePackageIsNotFoundItSendsA404Response(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $response = $this->put(route('packages.update', 45678), [
            'name' => 'Test Package',
            'duration_days' => 15
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Package Not Found', $response->json('message'));
    }

    /**
     * @test
     */
    public function itChecksThatPackageCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $package = Package::factory()->create();
        $response = $this->delete(route('packages.destroy', $package->id));
        $this->assertNull(
            Package::query()
                ->where('id', $package->id)
                ->first()
        );
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Package deleted successfully',
            $response->json('message')
        );
    }
}
