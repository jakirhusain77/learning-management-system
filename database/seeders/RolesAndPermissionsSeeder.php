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
        $permission2 = Permission::create([
            'name' => 'course-category',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'course-category.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        $permission3 = Permission::create([
            'name' => 'batches',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'batches.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        $permission4 = Permission::create([
            'name' => 'packages',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'packages.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        $permission5 = Permission::create([
            'name' => 'students',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'students.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.profile',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        $permission6 = Permission::create([
            'name' => 'enrollments',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'enrollments.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission6->id
        ]);
        Permission::create([
            'name' => 'enrollments.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission6->id
        ]);
        Permission::create([
            'name' => 'enrollments.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission6->id
        ]);
        Permission::create([
            'name' => 'enrollments.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission6->id
        ]);
        $permission7 = Permission::create([
            'name' => 'classes',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'classes.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission7->id
        ]);
        Permission::create([
            'name' => 'classes.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission7->id
        ]);
        Permission::create([
            'name' => 'classes.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission7->id
        ]);
        Permission::create([
            'name' => 'classes.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission7->id
        ]);
        $dashboard = Permission::create([
            'name' => 'dashboard',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'dashboard.index',
            'guard_name' => 'sanctum',
            'parent_id' => $dashboard->id
        ]);
        $assignments = Permission::create([
            'name' => 'assignments',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignments.index',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.update',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.re-submit',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        $results = Permission::create([
            'name' => 'results',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'results.index',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.update',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.assign-evaluator',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.download',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.add-feature-assignments',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.resubmission',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.resend-mail',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        $user_role = Permission::create([
            'name' => 'user-role',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'user-role.index',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.store',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.update',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        $bootcamp_writing_course = Permission::create([
            'name' => 'bootcamp-writing-course',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.index',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.store',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.update',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.bootcamp-criteria',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.view-assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.assignment.store',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.assignment.update',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        $topic = Permission::create([
            'name' => 'topic',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'topic.index',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        Permission::create([
            'name' => 'topic.update',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        $assignment_library = Permission::create([
            'name' => 'assignment-library.index',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignment-library.view-assignments',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.assignments.store',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.assignments.update',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        $assignment_sending_reports = Permission::create([
            'name' => 'assignment-sending-reports.index',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.details',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.details.csv',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
        ]);

        // create roles and assign created permissions

        // or may be done by chaining
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'super-admin',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());

        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'admin',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'director',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());

        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'manager',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'evaluator',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());

        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'student coach',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'writing coach',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(Permission::all());
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'career guide',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(['users.update', 'users.delete']);
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);
        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'placements team',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(['users.update', 'users.delete']);
        // $emailTemplate = new EmailTemplate([
        //     'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
        //     'mail_template' =>
        //         '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
        //     'status' => EmailTemplate::STATUS_ACTIVE
        // ]);

        // $role = Role::create([
        //     'status' => 1,
        //     'name' => 'freelancing team',
        //     'guard_name' => 'sanctum'
        // ]);
        // $role->emailTemplate()->save($emailTemplate);
        // $role->givePermissionTo(['users.update', 'users.delete']);
    }
}
