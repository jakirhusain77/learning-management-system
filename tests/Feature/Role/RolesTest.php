<?php

namespace Tests\Feature\Role;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
    public function itListsAllRolesInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Role::create([
            'status' => 1,
            'name' => 'super-admin'
        ]);
        Role::create([
            'status' => 1,
            'name' => 'admin'
        ]);

        $response = $this->get(route('roles.index'));
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertEquals('super-admin', $response->json('data')[0]['name']);
        $this->assertEquals('admin', $response->json('data')[1]['name']);
    }

    /**
     * @test
     */
    public function itChecksThatRoleCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Permission::create([
            'name' => 'users.index',
            'guard_name' => 'web'
        ]);
        Permission::create([
            'name' => 'users.store',
            'guard_name' => 'web'
        ]);
        $response = $this->post(route('roles.store'), [
            'name' => 'Admin',
            'status' => 1,
            'permissions' => ['users.store', 'users.index']
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.role.id'));
        $this->assertNotNull($response->json('data.role.permissions'));
        $this->assertEquals(
            'Roles created successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itChecksThatRoleCanBeUpdated(): void
    {
        Role::create([
            'name' => 'Admin',
            'status' => 1
        ]);

        Permission::create([
            'name' => 'users.index',
            'guard_name' => 'web'
        ]);
        Permission::create([
            'name' => 'users.store',
            'guard_name' => 'web'
        ]);

        $this->actingAs(User::factory()->create());
        $role = Role::findByName('Admin');
        $response = $this->put(route('roles.update', $role->id), [
            'name' => 'Super-Admin',
            'role_id' => $role->id,
            'status' => 0,
            'permissions' => ['users.index', 'users.store']
        ]);
        $response->assertOk();
        $this->assertEquals('Super-Admin', $role->fresh()->name);
        $this->assertEquals(0, $role->fresh()->status);
        $this->assertEquals('Super-Admin', $response->json('data.role.name'));
        $this->assertEquals(0, $response->json('data.role.status'));
        $this->assertEquals(
            'users.index',
            $response->json('data.role.permissions')[0]['name']
        );
        $this->assertArrayHasKey(
            'name',
            $response->json('data.role.permissions')[0]
        );
    }

    /**
     * @test
     */
    public function itChecksThatRoleCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $role = Role::create([
            'name' => 'Admin',
            'status' => 1
        ]);

        $response = $this->delete(route('roles.destroy', $role->id));
        $this->assertSoftDeleted('roles', ['id' => $role->id]);
        $this->assertEquals([], $response->json('data'));
    }
}
