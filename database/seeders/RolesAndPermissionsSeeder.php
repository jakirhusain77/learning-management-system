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
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'director'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'manager'
        ])->givePermissionTo(Permission::all());
        Role::create([
            'status' => 1,
            'name' => 'evaluator'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'student coach'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'writing coach'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'career guide'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'placements team'
        ])->givePermissionTo(['users.update', 'users.delete']);
        Role::create([
            'status' => 1,
            'name' => 'freelancing team'
        ])->givePermissionTo(['users.update', 'users.delete']);
    }
}
