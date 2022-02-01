<?php

namespace Tests\Feature\Permission;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllPermissions()
    {
        Sanctum::actingAs(User::factory()->create());
        Permission::create([
            'name' => 'users.index'
        ]);
        Permission::create([
            'name' => 'users.store'
        ]);
        Permission::create([
            'name' => 'users.update'
        ]);
        Permission::create([
            'name' => 'users.delete'
        ]);

        $response = $this->get(route('permissions.index'));
        $response->assertOk();
        $response->assertJsonCount(4, 'data');
        $this->assertEquals('users.index', $response->json('data')[0]['name']);
    }
}
