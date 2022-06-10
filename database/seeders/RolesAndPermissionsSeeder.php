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
        $permission = Permission::create([ // users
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
        $permission1 = Permission::create([ // courses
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
        Permission::create([
            'name' => 'courses.course-criteria',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.index',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.store',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.update',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        $permission2 = Permission::create([ // course-category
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
        $permission3 = Permission::create([ // batches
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
        $permission4 = Permission::create([ // packages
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
        $permission5 = Permission::create([ // students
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
        Permission::create([
            'name' => 'students.active',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.deactive',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        $enrollments = Permission::create([ // enrollments
            'name' => 'enrollments',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'enrollments.index',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.store',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.update',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.enrollment-csv',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.assignment-csv',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.active-enrollment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.deactive-enrollment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-certification',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.remove-certification',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-multiple-student-batch',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        $classes = Permission::create([ // classes
            'name' => 'classes',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'classes.index',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.store',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.update',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.details',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.details.sync',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        $dashboard = Permission::create([ // dashboard
            'name' => 'dashboard',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'dashboard.index',
            'guard_name' => 'sanctum',
            'parent_id' => $dashboard->id
        ]);
        $assignments = Permission::create([ //assignments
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
            'name' => 'assignments.submit',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        $results = Permission::create([ // results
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
            'name' => 'results.remove-feature-assignments',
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
        $user_role = Permission::create([ // user_role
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
        $bootcamp_writing_course = Permission::create([ // bootcamp_writing_course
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
            'name' => 'bootcamp-writing-course.bootcamp-criteria.delete',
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
        $topic = Permission::create([ // topics
            'name' => 'topic',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'topic.index',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        Permission::create([
            'name' => 'topic.store',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        $assignment_library = Permission::create([ // assignment_library
            'name' => 'assignment-library',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignment-library.index',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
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
        Permission::create([
            'name' => 'assignment-library.assignments.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        $assignment_sending_reports = Permission::create([ // assignment_sending_reports
            'name' => 'assignment-sending-reports',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.index',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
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
        $enrollment_csv_report = Permission::create([ // enrollment_csv_report
            'name' => 'enrollment-csv-report',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'enrollment-csv-report.index',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollment_csv_report->id
        ]);
        Permission::create([
            'name' => 'enrollment-csv-report.download',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollment_csv_report->id
        ]);
        $performances = Permission::create([ // performances
            'name' => 'performances',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'performances.index',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        Permission::create([
            'name' => 'performances.course-wise-performance',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        Permission::create([
            'name' => 'performances.batch-wise-performance',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        $course_completion_master = Permission::create([ // course_completion_master
            'name' => 'course-completion-master',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'course-completion-master.index',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        $nps = Permission::create([ // nps
            'name' => 'nps',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'nps.index',
            'guard_name' => 'sanctum',
            'parent_id' => $nps->id
        ]);
        $assignment_csat = Permission::create([ // assignment_csat
            'name' => 'assignment-csat',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'assignment-csat.index',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_csat->id
        ]);
        $evaluator_csat = Permission::create([ // evaluator_csat
            'name' => 'evaluator-csat',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'evaluator-csat.index',
            'guard_name' => 'sanctum',
            'parent_id' => $evaluator_csat->id
        ]);
        $class_csat = Permission::create([ // class_csat
            'name' => 'class-csat',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'class-csat.index',
            'guard_name' => 'sanctum',
            'parent_id' => $class_csat->id
        ]);
        $evaluators = Permission::create([ // evaluators
            'name' => 'evaluators',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'evaluators.index',
            'guard_name' => 'sanctum',
            'parent_id' => $evaluators->id
        ]);
        $forum = Permission::create([ // forum
            'name' => 'forum',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'forum.index',
            'guard_name' => 'sanctum',
            'parent_id' => $forum->id
        ]);
        $project_managements = Permission::create([ // project_management
            'name' => 'project-managements',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'project-managements.index',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.store',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.update',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.store',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.update',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.store',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.update',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.view-details',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.add-comment',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        $notifications = Permission::create([ // notifications
            'name' => 'notifications',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'notifications.index',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.update',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.send',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.index',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.store',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.update',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.delete',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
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
