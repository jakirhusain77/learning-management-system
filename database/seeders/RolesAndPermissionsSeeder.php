<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

        // create roles and assign created permissions

        // or may be done by chaining

        Role::create([
            'status' => 1,
            'name' => 'super-admin'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'admin'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'director'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'manager'
        ])->givePermissionTo(Permission::all());
    }
}
