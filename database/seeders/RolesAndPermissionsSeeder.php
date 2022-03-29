<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Permission\Entities\Permission;
use Modules\Role\Entities\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[
            \Spatie\Permission\PermissionRegistrar::class
        ]->forgetCachedPermissions();

        // create permissions
        Permission::create([
            'name' => 'users.index',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'users.store',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'users.update',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'users.delete',
            'guard_name' => 'sanctum'
        ]);

        // create roles and assign created permissions

        // or may be done by chaining

        Role::create([
            'status' => 1,
            'name' => 'super-admin',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'admin',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'director',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'manager',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'evaluator',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'student coach',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'writing coach',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'career guide',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'placements team',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'freelancing team',
            'guard_name' => 'sanctum'
        ])->givePermissionTo(['users.update', 'users.delete']);
    }
}
