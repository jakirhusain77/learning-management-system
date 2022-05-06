<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\Permission\Entities\Permission;
use Modules\Role\Entities\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // create permissions
        $permission = Permission::create([
            'name' => 'users',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'users.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        $permission1 = Permission::create([
            'name' => 'courses',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'courses.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);

        // create roles and assign created permissions

        // or may be done by chaining
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'super-admin',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());

        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'admin',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'director',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());

        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'manager',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'evaluator',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());

        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'student coach',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'writing coach',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(Permission::all());
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'career guide',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(['users.update', 'users.delete']);
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::create([
            'status' => 1,
            'name' => 'placements team',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(['users.update', 'users.delete']);
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);

        $role = Role::create([
            'status' => 1,
            'name' => 'freelancing team',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(['users.update', 'users.delete']);
    }
}
