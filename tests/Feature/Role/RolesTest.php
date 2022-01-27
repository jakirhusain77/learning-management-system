<?php

namespace Tests\Feature\Role;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllRolesInPaginateWay()
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $response = $this->get(route('roles.index'));
        $response->assertOk();
        $response->assertJsonCount(4, 'data');
        $this->assertEquals('super-admin', $response->json('data')[0]['name']);
    }

    /**
     * @test
     */
    public function itChecksThatRoleCanBeStored()
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->post(route('roles.store'), [
            'name' => 'Admin',
            'status' => 1
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.role.id'));
        $this->assertEquals(
            'Roles created successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatUserCanBeUpdated()
    {
        Role::create([
            'name' => 'Admin',
            'status' => 1
        ]);
        $this->actingAs(User::factory()->create());
        $role = Role::findByName('Admin');
        $response = $this->put(route('roles.update', $role->id), [
            'name' => 'Super-Admin',
            'role_id' => $role->id,
            'status' => 0
        ]);
        $response->assertOk();
        $this->assertEquals('Super-Admin', $role->fresh()->name);
        $this->assertEquals(0, $role->fresh()->status);
        $this->assertEquals('Super-Admin', $response->json('data.role.name'));
        $this->assertEquals(0, $response->json('data.role.status'));
    }

    /**
     * @test
     */
    public function itChecksThatUserCanBeDeleted()
    {
        Sanctum::actingAs(User::factory()->create());
        $role = Role::create([
            'name' => 'Admin',
            'status' => 1
        ]);

        $response = $this->delete(route('roles.destroy', $role->id));
        $this->assertNull($role->fresh());
        $this->assertEquals([], $response->json('data'));
    }
}
