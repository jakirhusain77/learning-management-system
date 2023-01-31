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
        $dashboard = Permission::create([
            // dashboard
            'name' => 'dashboard',
            'display_name' => 'Dashboard',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'dashboard'
        ]);
        Permission::create([
            'name' => 'dashboard.index',
            'display_name' => 'Dashboard',
            'guard_name' => 'sanctum',
            'parent_id' => $dashboard->id
        ]);
        $enrollments = Permission::create([
            // enrollments
            'name' => 'enrollments',
            'display_name' => 'Enrollment',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'enrollments/enrollment-list'
        ]);
        Permission::create([
            'name' => 'enrollments.index',
            'display_name' => 'Enrollment List',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.store',
            'display_name' => 'Add Enrollment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.update',
            'display_name' => 'Edit Enrollment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.delete',
            'display_name' => 'Delete Enrollment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.enrollment-csv',
            'display_name' => 'Enrollment CSV Upload',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.assignment-csv',
            'display_name' => 'Assignment CSV Upload',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.active-enrollment',
            'display_name' => 'Enrollment Activation',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.deactive-enrollment',
            'display_name' => 'Enrollment Deactivation',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-certification',
            'display_name' => 'Add Certificate',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.remove-certification',
            'display_name' => 'Remove Certificate',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-assignment',
            'display_name' => 'Add Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.add-multiple-student-batch',
            'display_name' => 'Add Batch',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.batch_migration',
            'display_name' => 'Batch Migration',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.course_migration',
            'display_name' => 'Course Migration',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        Permission::create([
            'name' => 'enrollments.bootcamp_migration',
            'display_name' => 'Bootcamp Migration',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollments->id
        ]);
        $assignments = Permission::create([
            //assignments
            'name' => 'assignments',
            'display_name' => 'Assignment',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'assignments/student-assignment-list'
        ]);
        Permission::create([
            'name' => 'assignments.index',
            'display_name' => 'Assignment List',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.update',
            'display_name' => 'Edit Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.delete',
            'display_name' => 'Delete Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        Permission::create([
            'name' => 'assignments.submit',
            'display_name' => 'Assignment Submission',
            'guard_name' => 'sanctum',
            'parent_id' => $assignments->id
        ]);
        $results = Permission::create([
            // results
            'name' => 'results',
            'display_name' => 'Result',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'results/result-list'
        ]);
        Permission::create([
            'name' => 'results.index',
            'display_name' => 'Result List',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.update',
            'display_name' => 'Edit Result',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.assign-evaluator',
            'display_name' => 'Assign Evaluator',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.download',
            'display_name' => 'Download Result',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.add-feature-assignments',
            'display_name' => 'Add Feature Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.remove-feature-assignments',
            'display_name' => 'Remove Feature Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.resubmission',
            'display_name' => 'Resubmission',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        Permission::create([
            'name' => 'results.resend-mail',
            'display_name' => 'Send Mail',
            'guard_name' => 'sanctum',
            'parent_id' => $results->id
        ]);
        $permission5 = Permission::create([
            // students
            'name' => 'students',
            'display_name' => 'Student',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'students/student-list'
        ]);
        Permission::create([
            'name' => 'students.index',
            'display_name' => 'Student List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.store',
            'display_name' => 'Add Student',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.update',
            'display_name' => 'Edit Student',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.delete',
            'display_name' => 'Remove Student',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.profile',
            'display_name' => 'Student Profile',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.note',
            'display_name' => 'Add Note',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.active',
            'display_name' => 'Student Activation',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.deactive',
            'display_name' => 'Student Deactivation',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        Permission::create([
            'name' => 'students.login',
            'display_name' => 'Login As Student',
            'guard_name' => 'sanctum',
            'parent_id' => $permission5->id
        ]);
        $permission = Permission::create([
            // users
            'name' => 'users',
            'display_name' => 'User',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'users/user-list'
        ]);
        Permission::create([
            'name' => 'users.index',
            'display_name' => 'User List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.store',
            'display_name' => 'Add User',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.update',
            'display_name' => 'Edit User',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        Permission::create([
            'name' => 'users.delete',
            'display_name' => 'Remove User',
            'guard_name' => 'sanctum',
            'parent_id' => $permission->id
        ]);
        $user_role = Permission::create([
            // user_role
            'name' => 'user-role',
            'display_name' => 'User Role',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'users/role-list'
        ]);
        Permission::create([
            'name' => 'user-role.index',
            'display_name' => 'Role List',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.store',
            'display_name' => 'Add User Role',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.update',
            'display_name' => 'Update User Role',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        Permission::create([
            'name' => 'user-role.delete',
            'display_name' => 'Delete User Role',
            'guard_name' => 'sanctum',
            'parent_id' => $user_role->id
        ]);
        $permission1 = Permission::create([
            // courses
            'name' => 'courses',
            'display_name' => 'Course',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'course/course-list'
        ]);
        Permission::create([
            'name' => 'courses.index',
            'display_name' => 'Course List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.store',
            'display_name' => 'Add Course',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.update',
            'display_name' => 'Edit Course',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.delete',
            'display_name' => 'Delete Course',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.course-criteria',
            'display_name' => 'Set Criteria',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.index',
            'display_name' => 'Faq List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.store',
            'display_name' => 'Add Faq',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.update',
            'display_name' => 'Edit Faq',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        Permission::create([
            'name' => 'courses.faq.delete',
            'display_name' => 'Delete Faq',
            'guard_name' => 'sanctum',
            'parent_id' => $permission1->id
        ]);
        $permission2 = Permission::create([
            // course-category
            'name' => 'course-category',
            'display_name' => 'Course Category',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'course/category-list'
        ]);
        Permission::create([
            'name' => 'course-category.index',
            'display_name' => 'Course Category List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.store',
            'display_name' => 'Add Course Category',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.update',
            'display_name' => 'Update Course Category',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        Permission::create([
            'name' => 'course-category.delete',
            'display_name' => 'Delete Course Category',
            'guard_name' => 'sanctum',
            'parent_id' => $permission2->id
        ]);
        $bootcamp_writing_course = Permission::create([
            // bootcamp_writing_course
            'name' => 'bootcamp-writing-course',
            'display_name' => 'Bootcamp Writing Course',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'course/bootcamp-list'
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.index',
            'display_name' => 'Bootcamp Writing Course List',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.store',
            'display_name' => 'Add Bootcamp Writing Course',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.update',
            'display_name' => 'Update Bootcamp Writing Course',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.bootcamp-criteria',
            'display_name' => 'Bootcamp Criteria',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.bootcamp-criteria.delete',
            'display_name' => 'Bootcamp Criteria Delete',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.view-assignment',
            'display_name' => 'View Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.assignment.store',
            'display_name' => 'Add Bootcamp Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        Permission::create([
            'name' => 'bootcamp-writing-course.assignment.update',
            'display_name' => 'Update Bootcamp Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamp_writing_course->id
        ]);
        $permission3 = Permission::create([
            // batches
            'name' => 'batches',
            'display_name' => 'Batch',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'batch/batch-list'
        ]);
        Permission::create([
            'name' => 'batches.index',
            'display_name' => 'Batch List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.store',
            'display_name' => 'Add Batch',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.update',
            'display_name' => 'Update Batch',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        Permission::create([
            'name' => 'batches.delete',
            'display_name' => 'Delete Batch',
            'guard_name' => 'sanctum',
            'parent_id' => $permission3->id
        ]);
        $permission4 = Permission::create([
            // packages
            'name' => 'packages',
            'display_name' => 'Package',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'packages/package-list'
        ]);
        Permission::create([
            'name' => 'packages.index',
            'display_name' => 'Package List',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.store',
            'display_name' => 'Add Package',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.update',
            'display_name' => 'Update Package',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        Permission::create([
            'name' => 'packages.delete',
            'display_name' => 'Delete Package',
            'guard_name' => 'sanctum',
            'parent_id' => $permission4->id
        ]);
        $topic = Permission::create([
            // topics
            'name' => 'topic',
            'display_name' => 'Topic',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'topic/topic-list'
        ]);
        Permission::create([
            'name' => 'topic.index',
            'display_name' => 'Topic List',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        Permission::create([
            'name' => 'topic.store',
            'display_name' => 'Add Topic',
            'guard_name' => 'sanctum',
            'parent_id' => $topic->id
        ]);
        $assignment_library = Permission::create([
            // assignment_library
            'name' => 'assignment-library',
            'display_name' => 'Assignment Library',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'assignments/assignment-library-list'
        ]);
        Permission::create([
            'name' => 'assignment-library.index',
            'display_name' => 'Assignment Library List',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.view-assignments',
            'display_name' => 'View Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.assignments.store',
            'display_name' => 'Add Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.assignments.update',
            'display_name' => 'Update Assignment',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        Permission::create([
            'name' => 'assignment-library.assignments.delete',
            'display_name' => 'Assignment Delete',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_library->id
        ]);
        $assignment_sending_reports = Permission::create([
            // assignment_sending_reports
            'name' => 'assignment-sending-reports',
            'display_name' => 'Assignment Sending Reports',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'assignments/assignment-sending-reports'
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.index',
            'display_name' => 'Assignment Sending Reports List',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.details',
            'display_name' => 'Assignment Sending Reports Details',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
        ]);
        Permission::create([
            'name' => 'assignment-sending-reports.details.csv',
            'display_name' => 'Assignment Sending Reports Details CSV',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_sending_reports->id
        ]);
        $enrollment_csv_report = Permission::create([
            // enrollment_csv_report
            'name' => 'enrollment-csv-report',
            'display_name' => 'Enrollment CSV Report',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/enrollment-csv-report'
        ]);
        Permission::create([
            'name' => 'enrollment-csv-report.index',
            'display_name' => 'Enrollment CSV List',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollment_csv_report->id
        ]);
        Permission::create([
            'name' => 'enrollment-csv-report.download',
            'display_name' => 'Enrollment CSV Download',
            'guard_name' => 'sanctum',
            'parent_id' => $enrollment_csv_report->id
        ]);
        $performances = Permission::create([
            // performances
            'name' => 'performances',
            'display_name' => 'Performance',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/performance-list'
        ]);
        Permission::create([
            'name' => 'performances.index',
            'display_name' => 'Performance List',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        Permission::create([
            'name' => 'performances.course-wise-performance',
            'display_name' => 'Course Wise Performance',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        Permission::create([
            'name' => 'performances.batch-wise-performance',
            'display_name' => 'Batch Wise Performance',
            'guard_name' => 'sanctum',
            'parent_id' => $performances->id
        ]);
        $course_completion_master = Permission::create([
            // course_completion_master
            'name' => 'course-completion-master',
            'display_name' => 'Course Completation Master',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/course-completation-list'
        ]);
        Permission::create([
            'name' => 'course-completion-master.index',
            'display_name' => 'Course Completation Master List',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        Permission::create([
            'name' => 'course-completion-master.sendMail',
            'display_name' => 'Send Mail',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        Permission::create([
            'name' => 'course-completion-master.checkmcq',
            'display_name' => 'Check Mcq',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        Permission::create([
            'name' => 'course-completion-master.getCertificate',
            'display_name' => 'Get Certificate',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        Permission::create([
            'name' => 'course-completion-master.addTask',
            'display_name' => 'Add Task',
            'guard_name' => 'sanctum',
            'parent_id' => $course_completion_master->id
        ]);
        $nps = Permission::create([
            // nps
            'name' => 'nps',
            'display_name' => 'NPS',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/nps-list'
        ]);
        Permission::create([
            'name' => 'nps.index',
            'display_name' => 'Nps List',
            'guard_name' => 'sanctum',
            'parent_id' => $nps->id
        ]);
        $assignment_csat = Permission::create([
            // assignment_csat
            'name' => 'assignment-csat',
            'display_name' => 'Assignment CSAT',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/assignment-csat'
        ]);
        Permission::create([
            'name' => 'assignment-csat.index',
            'display_name' => 'Assignment CSAT List',
            'guard_name' => 'sanctum',
            'parent_id' => $assignment_csat->id
        ]);
        $evaluator_csat = Permission::create([
            // evaluator_csat
            'name' => 'evaluator-csat',
            'display_name' => 'Evaluator CSAT',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/evaluator-csat'
        ]);
        Permission::create([
            'name' => 'evaluator-csat.index',
            'display_name' => 'Evaluator CSAT List',
            'guard_name' => 'sanctum',
            'parent_id' => $evaluator_csat->id
        ]);
        $class_csat = Permission::create([
            // class_csat
            'name' => 'class-csat',
            'display_name' => 'Class CSAT',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'reports/class-csat'
        ]);
        Permission::create([
            'name' => 'class-csat.index',
            'display_name' => 'Class CSAT List',
            'guard_name' => 'sanctum',
            'parent_id' => $class_csat->id
        ]);
        $evaluators = Permission::create([
            // evaluators
            'name' => 'evaluators',
            'display_name' => 'Evaluator',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'users/evaluator'
        ]);
        Permission::create([
            'name' => 'evaluators.index',
            'display_name' => 'Evaluator List',
            'guard_name' => 'sanctum',
            'parent_id' => $evaluators->id
        ]);
        $forum = Permission::create([
            // forum
            'name' => 'forum',
            'display_name' => 'Forum',
            'guard_name' => 'sanctum'
        ]);
        Permission::create([
            'name' => 'forum.index',
            'display_name' => 'Forum List',
            'guard_name' => 'sanctum',
            'parent_id' => $forum->id
        ]);
        $project_managements = Permission::create([
            // project_management
            'name' => 'project-managements',
            'display_name' => 'Project Management',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'project/project-management-list'
        ]);
        Permission::create([
            'name' => 'project-managements.index',
            'display_name' => 'Project Management List',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.store',
            'display_name' => 'Add Project Management',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.update',
            'display_name' => 'Edit Project Management',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column',
            'display_name' => 'Project Column List ',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.store',
            'display_name' => 'Add Project Column',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.update',
            'display_name' => 'Update Project Management',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.project-column.delete',
            'display_name' => 'Delete Project Management',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list',
            'display_name' => 'Task List',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.store',
            'display_name' => 'Add Task',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.update',
            'display_name' => 'Update Task',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.view-details',
            'display_name' => 'View Details',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        Permission::create([
            'name' => 'project-managements.task-list.add-comment',
            'display_name' => 'Add Comment',
            'guard_name' => 'sanctum',
            'parent_id' => $project_managements->id
        ]);
        $notifications = Permission::create([
            // notifications
            'name' => 'notifications',
            'display_name' => 'Notification',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'notification/notification-list'
        ]);
        Permission::create([
            'name' => 'notifications.index',
            'display_name' => 'Notification List',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.update',
            'display_name' => 'Notification Edit',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.send',
            'display_name' => 'Send Notification',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.index',
            'display_name' => 'Read Comments',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.store',
            'display_name' => 'Add Comment',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.update',
            'display_name' => 'Update Comment',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        Permission::create([
            'name' => 'notifications.comments.delete',
            'display_name' => 'Delete Comment',
            'guard_name' => 'sanctum',
            'parent_id' => $notifications->id
        ]);
        $classes = Permission::create([
            // classes
            'name' => 'classes',
            'display_name' => 'Class',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'class/class-list'
        ]);
        Permission::create([
            'name' => 'classes.index',
            'display_name' => 'Class List',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.store',
            'display_name' => 'Add Class',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.update',
            'display_name' => 'Update Class',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.delete',
            'display_name' => 'Delete Class',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.details',
            'display_name' => 'Class Details',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        Permission::create([
            'name' => 'classes.details.sync',
            'display_name' => 'Sync',
            'guard_name' => 'sanctum',
            'parent_id' => $classes->id
        ]);
        $admin_notification = Permission::create([
            // admin notification
            'name' => 'admin.notification',
            'display_name' => 'Admin Notification',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'notification/admin-notification'
        ]);
        Permission::create([
            'name' => 'admin.notification.list',
            'display_name' => 'Admin Notification List',
            'guard_name' => 'sanctum',
            'parent_id' => $admin_notification->id
        ]);
        $books = Permission::create([
            'name' => 'book',
            'display_name' => 'Book Master',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'book/book-list'
        ]);
        Permission::create([
            'name' => 'book.list',
            'display_name' => 'Book List',
            'guard_name' => 'sanctum',
            'parent_id' => $books->id
        ]);
        Permission::create([
            'name' => 'book.add',
            'display_name' => 'Add Book',
            'guard_name' => 'sanctum',
            'parent_id' => $books->id
        ]);
        Permission::create([
            'name' => 'book.edit',
            'display_name' => 'Edit Book',
            'guard_name' => 'sanctum',
            'parent_id' => $books->id
        ]);
        $bootcamps = Permission::create([
            'name' => 'bootcamp_book',
            'display_name' => 'Bootcamp Book',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'bootcamp/bootcamp-list'
        ]);
        Permission::create([
            'name' => 'bootcamp_book.list',
            'display_name' => 'Bootcamp Book List',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamps->id
        ]);
        Permission::create([
            'name' => 'bootcamp_book.add',
            'display_name' => 'Add Bootcamp Book',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamps->id
        ]);
        Permission::create([
            'name' => 'bootcamp_book.edit',
            'display_name' => 'Edit Bootcamp Book',
            'guard_name' => 'sanctum',
            'parent_id' => $bootcamps->id
        ]);
        $hard_copy_delivery = Permission::create([
            'name' => 'hard_copy_delivery',
            'display_name' => 'Hard Copy Delivery',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'book/hard-copy-delivery'
        ]);
        Permission::create([
            'name' => 'hard_copy_delivery.list',
            'display_name' => 'Hard Copy Delivery Listing',
            'guard_name' => 'sanctum',
            'parent_id' => $hard_copy_delivery->id
        ]);
        Permission::create([
            'name' => 'hard_copy_delivery.export',
            'display_name' => 'Hard Copy Delivery Export',
            'guard_name' => 'sanctum',
            'parent_id' => $hard_copy_delivery->id
        ]);
        // pc details
        // $pc_details = Permission::create([
        //     'name' => 'pc-details',
        //     'display_name' => 'PC Details',
        //     'guard_name' => 'sanctum',
        //     'display_endpoint' => 'pc/pc-details'
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.index',
        //     'display_name' => 'PC Details List',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.details',
        //     'display_name' => 'PC Details',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.currentAllocation',
        //     'display_name' => 'PC-Details.Current-Allocation',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.allAllocation',
        //     'display_name' => 'PC-Details.All-Allocation',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.onSchedule',
        //     'display_name' => 'PC-Details.On-Schedule',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.missed',
        //     'display_name' => 'PC-Details.Missed',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.slipped',
        //     'display_name' => 'PC-Details.Slipped',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // Permission::create([
        //     'name' => 'pc-details.upcoming',
        //     'display_name' => 'PC-Details.Upcoming',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $pc_details->id
        // ]);
        // my allocation
        $my_allocation = Permission::create([
            'name' => 'my_allocation',
            'display_name' => 'My Allocation',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'pc/allocation'
        ]);
        Permission::create([
            'name' => 'my_allocation.index',
            'display_name' => 'My Allocation List',
            'guard_name' => 'sanctum',
            'parent_id' => $my_allocation->id
        ]);
        Permission::create([
            'name' => 'my_allocation.updateCallDetails',
            'display_name' => 'Update Call Details',
            'guard_name' => 'sanctum',
            'parent_id' => $my_allocation->id
        ]);
        // Permission::create([
        //     'name' => 'my-allocation.recentlyAdded',
        //     'display_name' => 'my-allocation.recently-added',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.currentAllocation',
        //     'display_name' => 'my-allocation.current-allocation',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.allAllocation',
        //     'display_name' => 'my-allocation.all-allocation',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.onSchedule',
        //     'display_name' => 'my-allocation.on-schedule',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.missed',
        //     'display_name' => 'my-allocation.missed',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.slipped',
        //     'display_name' => 'my-allocation.slipped',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // Permission::create([
        //     'name' => 'my-allocation.upcoming',
        //     'display_name' => 'my-allocation.upcoming',
        //     'guard_name' => 'sanctum',
        //     'parent_id' => $my_allocation->id
        // ]);
        // pc allocation
        $pc_allocation = Permission::create([
            'name' => 'pc_allocation',
            'display_name' => 'Pc Allocation System',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'pc/list'
        ]);
        Permission::create([
            'name' => 'pc_allocation.index',
            'display_name' => 'PC List',
            'guard_name' => 'sanctum',
            'parent_id' => $pc_allocation->id
        ]);
        Permission::create([
            'name' => 'pc_allocation.performanceCoach',
            'display_name' => 'Select Performance Coach',
            'guard_name' => 'sanctum',
            'parent_id' => $pc_allocation->id
        ]);
        // pc_master
        $pc_master = Permission::create([
            'name' => 'pc_master',
            'display_name' => 'PC Master',
            'guard_name' => 'sanctum',
            'display_endpoint' => 'pc-master'
        ]);
        Permission::create([
            'name' => 'pc-master.index',
            'display_name' => 'View Details',
            'guard_name' => 'sanctum',
            'parent_id' => $pc_master->id
        ]);

        // create roles and assign created permissions

        // or may be done by chaining
        $emailTemplate = new EmailTemplate([
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'mail_template' =>
                '<p>Available dynamic values to use in email subject and body&nbsp;are&nbsp;<code>{name}</code>,&nbsp;<code>{course_name}</code>,&nbsp;<code>{enrollment_code}</code>,&nbsp;<code>{batch_name}</code></p>',
            'status' => EmailTemplate::STATUS_ACTIVE
        ]);
        $role = Role::query()->create([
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

        $role = Role::create([
            'status' => 1,
            'name' => 'Career Guide/ Mentor',
            'guard_name' => 'sanctum'
        ]);
        $role->emailTemplate()->save($emailTemplate);
        $role->givePermissionTo(['users.update', 'users.delete']);
    }
}
