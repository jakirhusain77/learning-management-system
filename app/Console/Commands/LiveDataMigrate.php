<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StateSeeder;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Modules\Assignment\Entities\Assignment;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassHost;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassPackage;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\NotificationUser;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectCategory;
use Modules\ProjectManagement\Entities\ProjectMentor;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Role\Entities\Role;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;

class LiveDataMigrate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is for data migrate from older version Assignment Portal';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        // User Role
        $this->migrateUserRole();

        //Country table Migration
        $this->countryMigration();

        // State table Migration
        $this->stateMigration();

        // User table Migration
        $this->migrateUser();

        //Migrate Course Category
        $this->courseCategoryMigrate();

        //Migrate Course Batches
        $this->batchMigrations();

        //Migrate Courses
        $this->courseMigrations();

        //Migrate Topics
        $this->topicsMigrations();

        //Migrate Packages
        $this->packageMigrations();

        //Migrate Packages
        $this->packageCourseMappingMigrations();
//
//        // Migrate Assignment Library
//        $this->assignmentLibraryMigrations();
//
//        // Migrate Students
//        $this->studentMigrations();
//
//        // Migrate Enrollments
//        $this->enrollmentsMigrations();

        // Migrate Package Enrollments
        $this->PackageEnrollmentsMigrations();

        // Migrate Projects
        $this->projectsMigrations();

        // Migrate Projects Categories
        $this->projectCategoriesMigrations();

        // Migrate Projects Categories
        //        $this->projectTaskStudentFilesMigrations();

        // Migrate Notifications Categories
        $this->notificationCategoriesMigrations();

        // Migrate Notifications Channels
        $this->notificationChannelsMigrations();

        // Migrate Notifications Tags
        $this->notificationTagsMigrations();

        // Migrate Notifications
        $this->notificationsMigrations();

        // Migrate Notifications Tags Mapping
        $this->notificationTagsMappingMigrations();

        // Migrate Notifications Users
        $this->notificationUsersMappingMigrations();

        // Migrate Notifications Comments
        $this->notificationCommentsMigrations();

        // Migrate Classes
        $this->classesMigrations();

        // Migrate Classes Hosts
        $this->classHostsMigrations();


        // Migrate Classes CSAT Form
        $this->classCSATFormMigrations();

        // Migrate Classes CSAT Form Reasons
        $this->classCSATFormReasonMigrations();

        // Migrate Classes CSAT Form Reasons Mapping
        $this->classCsatFormReasonMappingMigrations();

        // Migrate Classes Course Mapping
        $this->classCourseMappingMigrations();

        // Migrate Classes Batch Mapping
        $this->classBatchMappingMigrations();

        // Migrate Classes Topic Mapping
        $this->classTopicAndTypeMappingMigrations();

        return 0;
    }

    private function migrateUserRole(): void
    {
        $this->alert('User Category/Role Started ');
        $roles = DB::connection('staging')->table('tbl_user_category')->orderBy('id')->cursor();
        foreach ($roles as $role) {
            try {
                Role::query()->create([
                    'id' => $role->id,
                    'name' => $role->name,
                    'guard_name' => 'sanctum',
                    'status' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => 1
                ]);
            } catch (QueryException $e) {
                echo $e->getMessage();
            }
        }
        $this->alert('User Category/Role ended ');
    }

    private function countryMigration(): void
    {
        $this->alert('Country migration started ');
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        $this->alert('Country migration ended ');
    }

    private function stateMigration(): void
    {
        $this->alert('State migration started ');
        app(DatabaseSeeder::class)->call(StateSeeder::class);
        $this->alert('State migration ended ');
    }

    private function migrateUser(): void
    {
        // User table Migration
        $this->alert('User Table Migration Started ');
        $users = DB::connection('staging')->table('tbl_users')->orderBy('id')->cursor();
        foreach ($users as $user) {
            try {
                $this->createUser($user);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('User Table Migration End ');
    }

    /**
     * @param mixed $user
     * @return void
     */
    private function createUser(mixed $user): void
    {
        $userExplodedNames = explode(' ', $user->full_name);
        $createdUser = User::query()->create([
            'id' => $user->id,
            'title' => '',
            'first_name' =>
                count($userExplodedNames) > 1
                    ? $userExplodedNames[0]
                    : $user->full_name,
            'last_name' =>
                count($userExplodedNames) > 1
                    ? str_replace($userExplodedNames[0], '', $user->full_name)
                    : '',
            'full_name' => $user->full_name,
            'email' => $user->email,
            'calendly_link' =>
                $user->calendly_link == '' ? null : $user->calendly_link,
            'country_id' => '91',
            'phone' => $user->phone,
            'status' => $this->checkUserStatus($user->status),
            'kanboard_id' => $user->kanboard_id,
            'forum_text' => $user->forum_token,
            'forum_token_time' =>
                $user->forum_token_insert == '0000-00-00'
                    ? null
                    : $user->forum_token_insert,
            'password' => bcrypt($user->password)
        ]);
        $createdUser->assignRole($user->category_id);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkUserStatus($status): int
    {
        if ($status === 'A') {
            return User::USER_APPROVED;
        }
        if ($status === 'P') {
            return User::USER_PENDING;
        }
        return User::USER_DISABLED;
    }

    private function courseCategoryMigrate(): void
    {
        $this->alert('Course Category Started ');

        $courseCategories = DB::connection('staging')->table('tbl_course_category')->orderBy('id')->cursor();

        CourseCategory::query()->create([
            'parent_id' => null,
            'category_name' => 'Bootcamp Written Assignment',
            'status' => 1,
            'created_by' => 1
        ]);
        foreach ($courseCategories as $category) {
            try {
                $this->createCategory($category);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course Category ended ');
    }

    /**
     * @param mixed $category
     * @return void
     */
    private function createCategory(mixed $category): void
    {
        CourseCategory::query()->create([
            'id' => $category->id,
            'parent_id' => $category->id_parent,
            'category_name' => $category->category_name,
            'status' => $this->checkCourseCategoryStatus(
                $category->status
            ),
            'created_by' => 1
        ]);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkCourseCategoryStatus($status): int
    {
        if ($status === 'A') {
            return 1;
        }
        if ($status === 'D') {
            return 3;
        }

        return 2;
    }

    private function batchMigrations(): void
    {
        $this->alert('Batch migration Started ');

        $batches = DB::connection('staging')->table('tbl_batch')->orderBy('id')->cursor();

        foreach ($batches as $batch) {
            try {
                $this->createBatch($batch);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Batch migration ended ');
    }

    /**
     * @param mixed $batch
     * @return void
     */
    private function createBatch(mixed $batch): void
    {
        CourseBatch::query()->create([
            'id' => $batch->id,
            'batch_date' => $batch->batch_name,
            'start_date' => today(),
            'date_of_compilation' => today()->addDay(),
            'added_by' => 1,
            'status' => $this->checkCourseBatchStatus($batch->status),
            'created_at' => $batch->added_date,
            'updated_at' => $batch->modified_date
        ]);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkCourseBatchStatus($status): int
    {
        if ($status === 'A') {
            return CourseBatch::STATUS_ACTIVE;
        }
        return CourseBatch::STATUS_PENDING;
    }

    private function courseMigrations(): void
    {
        $this->alert('Course migration Started ');

        $courses = DB::connection('staging')->table('tbl_course')->orderBy('id')->cursor();

        foreach ($courses as $course) {
            try {
                $dbCategory = DB::connection('staging')
                    ->table('tbl_course_category')
                    ->where('id', '=', $course->course_category_id)->first();

                if (!$dbCategory) {
                    continue;
                }

                $categoryFromNewDataBase = CourseCategory::query()->find(
                    $course->course_category_id
                );

                if (!$categoryFromNewDataBase) {
                    $this->createCategory($dbCategory);
                }

                Course::query()->create([
                    'id' => $course->id,
                    'status' => $this->checkCourseStatus($course->status),
                    'course_name' => $course->course_name,
                    'course_type' => Course::SIMPLE_COURSE,
                    'duration_days' => $course->duration_days ?? 10,
                    'course_category_id' =>
                        $course->course_category_id === 0
                            ? 1
                            : $course->course_category_id,
                    'default_evaluator_id' => 1,
                    'default_written_evaluator_id' => 1,
                    'student_coach_id' =>
                        $course->student_couch === 0
                            ? null
                            : $course->student_couch,
                    'student_writing_coach_id' =>
                        $course->writing_coach === 0
                            ? null
                            : $course->writing_coach,
                    'freelance_id' => $this->checkCourseFreelancer(
                        $course->freelanc
                    ),
                    'placement_id' => $this->checkCoursePlacement(
                        $course->placement
                    ),
                    'created_by' => 1,
                    'updated_by' => 1
                ]);

                if (!is_null($course->user_id)) {
                    $user_ids = explode(',', $course->user_id);
                    foreach ($user_ids as $id) {
                        $user = User::query()->find($id);
                        if ($user) {
                            CourseEvaluatorMapping::query()->create([
                                'course_id' => $course->id,
                                'evaluator_id' => $user->id
                            ]);
                        }
                    }
                }

                if (!is_null($course->mentor)) {
                    $evaluators_ids = explode(',', $course->mentor);
                    foreach ($evaluators_ids as $id) {
                        $user = User::query()->find($id);
                        if ($user) {
                            CourseMentorMapping::query()->create([
                                'course_id' => $course->id,
                                'mentor_id' => $user->id
                            ]);
                        }
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course migration ended ');
    }

    /**
     * @param $status
     * @return int
     */
    private function checkCourseStatus($status): int
    {
        if ($status === 'A') {
            return Course::SIMPLE_COURSE;
        }
        return Course::STATUS_PENDING;
    }

    private function checkCourseFreelancer($freelancer)
    {
        if ($freelancer === 0) {
            return null;
        }
        $user = User::query()->find($freelancer);
        return $user->id ?? null;
    }

    private function checkCoursePlacement($placement)
    {
        if ($placement === 0) {
            return null;
        }
        $user = User::query()->find($placement);
        return $user->id ?? null;
    }

    private function topicsMigrations(): void
    {
        $this->alert('Topics migration Started ');

        $topics = DB::connection('staging')->table('tbl_topic_master')->orderBy('id')->cursor();

        foreach ($topics as $topic) {
            try {
                $this->createTopic($topic);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Topics migration ended ');
    }

    /**
     * @param mixed $topic
     * @return void
     */
    private function createTopic(mixed $topic): void
    {
        Topic::query()->insert([
            'id' => $topic->id,
            'title' => $topic->topic_name,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $topic->added_date,
            'updated_at' => $topic->modified_date
        ]);
    }

    private function packageMigrations(): void
    {
        $this->alert('Package migration Started ');

        $packages = DB::connection('staging')->table('tbl_package_master')->orderBy('id')->cursor();

        foreach ($packages as $package) {
            try {
                $dbUser = DB::connection('staging')
                    ->table('tbl_users')
                    ->where('id', '=', 1)
                    ->first();

                if ($dbUser) {
                    $userFormNewDataBase = User::query()->find(
                        1
                    );
                    if (!$userFormNewDataBase) {
                        $this->createUser($dbUser);
                    }
                }
                Package::query()->create([
                    'id' => $package->id,
                    'name' => $package->pkg_name,
                    'duration_days' => $package->pkg_duration,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $package->added_date,
                    'updated_at' => $package->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Package migration ended ');
    }

    private function packageCourseMappingMigrations(): void
    {
        $this->alert('Package Course Mapping migration Started ');

        $packageCourseMappings = DB::connection('staging')->table('tbl_pkg_course_mapping')->orderBy('id')->cursor();

        foreach ($packageCourseMappings as $mapping) {
            try {
                PackageCourseMapping::query()->create([
                    'id' => $mapping->id,
                    'package_id' => $mapping->pkg_id,
                    'course_id' => $mapping->course_id,
                    'created_at' => $mapping->added_date,
                    'updated_at' => $mapping->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Package Course Mapping migration ended ');
    }

    private function assignmentLibraryMigrations(): void
    {
        $this->alert('Assignment Library migration Started ');

        $assignments = DB::connection('staging')->table('tbl_course_assignment_mapping')->orderBy('id')->cursor();

        foreach ($assignments as $assignment) {
            try {
                $dbCourse = DB::connection('staging')
                    ->table('tbl_course')
                    ->where('id', '=', $assignment->course_id)
                    ->first();

                if (!$dbCourse) {
                    continue;
                }

                $courseFromNewDataBase = Course::query()->find(
                    $assignment->course_id
                );

                if (!$courseFromNewDataBase) {
                    $this->createCourse($dbCourse);
                }

                $dbTopic = DB::connection('staging')
                    ->table('tbl_topic_master')
                    ->where('id', '=', $assignment->assignment_topic)->first();

                if (!$dbTopic) {
                    continue;
                }

                $topicFormNewDataBase = Topic::query()->find(
                    $assignment->assignment_topic
                );

                if (!$topicFormNewDataBase) {
                    $this->createTopic($dbTopic);
                }

                Assignment::query()->create([
                    'id' => $assignment->id,
                    'course_id' => $assignment->course_id,
                    'topic_id' => $assignment->assignment_topic,
                    'assignment_code' => $assignment->assignment_code,
                    'assignment_download_file' =>
                        $assignment->assignment_download_file,
                    'assignment_type' => $assignment->assignment_type,
                    'number_of_exercises' => 2,
                    'plagiarism' => $assignment->plagreq,
                    'word_count' => $assignment->wordcount,
                    'ref_assignment_no' => $assignment->assignment_no,
                    'status' => $this->checkAssignmentStatus(
                        $assignment->status
                    ),
                    'package_id' => null,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $assignment->added_date,
                    'updated_at' => $assignment->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Assignment Library migration ended ');
    }

    /**
     * @param $course
     * @return void
     */
    private function createCourse($course): void
    {
        if ($course->course_category_id === 0) {
            $course->course_category_id = 1;
        }
        $dbCategory = DB::connection('staging')
            ->table('tbl_course_category')
            ->where('id', '=', $course->course_category_id)->first();
        if ($dbCategory) {
            $categoryFromNewDataBase = CourseCategory::query()->find(
                $course->course_category_id
            );

            if (!$categoryFromNewDataBase) {
                $this->createCategory($dbCategory);
            }

            Course::query()->create([
                'id' => $course->id,
                'status' => $this->checkCourseStatus($course->status),
                'course_name' => $course->course_name,
                'course_type' => Course::SIMPLE_COURSE,
                'duration_days' => $course->duration_days ?? 10,
                'course_category_id' =>
                    $course->course_category_id === 0
                        ? 1
                        : $course->course_category_id,
                'default_evaluator_id' => 1,
                'default_written_evaluator_id' => 1,
                'student_coach_id' =>
                    $course->student_couch === 0
                        ? null
                        : $course->student_couch,
                'student_writing_coach_id' =>
                    $course->writing_coach === 0
                        ? null
                        : $course->writing_coach,
                'freelance_id' => $this->checkCourseFreelancer(
                    $course->freelanc
                ),
                'placement_id' => $this->checkCoursePlacement(
                    $course->placement
                ),
                'created_by' => 1,
                'updated_by' => 1
            ]);
        }
    }

    /**
     * @param $status
     * @return int
     */
    private function checkAssignmentStatus($status): int
    {
        if ($status === 'A') {
            return Assignment::STATUS_ACTIVE;
        }
        return Assignment::STATUS_DEACTIVE;
    }

    private function studentMigrations(): void
    {
        $this->alert('Students migration Started ');

        $students = DB::connection('staging')
            ->table('tbl_students')
            ->orderBy('id')
            ->cursor();

        foreach ($students as $student) {
            try {
                $this->createStudent($student);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Students migration ended ');
    }

    /**
     * @param $student
     * @return void
     */
    private function createStudent($student): void
    {
        Student::query()->create([
            'id' => $student->id,
            'reg_code' => $student->reg_code,
            'full_name' => $student->fullname,
            'email' => $student->student_email,
            'address' => $student->student_address,
            'phone' => $student->student_mobile ?? 918121020023,
            'kanboard_id' => $student->kanboard_id,
            'enrollment_form_filled_at' => $student->added_date,
            'password' => bcrypt($student->student_password),
            'forum_id' => $student->forum_id,
            'forum_access_token' => $student->forum_access_token,
            'forum_token_time' => $student->forum_token_insert,
            'what_are_you_doing_currently' => $student->what_are_you_doing,
            'forum_pass' => $student->forum_pass,
            'status' => $this->checkStudentStatus($student->status),
            'last_login' => $student->last_login,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $student->added_date,
            'updated_at' => $student->modified_date
        ]);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkStudentStatus($status): int
    {
        if ($status === 'A') {
            return Student::ACTIVE;
        }
        if ($status === 'P') {
            return Student::PENDING;
        }
        return Student::DISABLED;
    }

    private function enrollmentsMigrations(): void
    {
        $this->alert('Enrollments migration Started ');

        $enrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->whereNull('pkg_id')
            ->orderBy('id')
            ->cursor();

        foreach ($enrollments as $enrollment) {
            try {
                $student = DB::connection('staging')->select(
                    "select * from tbl_students where id = {$enrollment->student_id} LIMIT 1"
                );
                if ($student) {
                    $this->createStudent($student[0]);
                }
                $newEnrollment = $this->getNewEnrollment($enrollment);

                $studentAssignments = DB::connection('staging')->select(
                    "select * from tbl_student_course_batch_assignement where student_course_batch_id = {$enrollment->id}"
                );

                if ($studentAssignments) {
                    foreach ($studentAssignments as $studentAssignment) {
                        $assignmentLibrary = Assignment::query()->create([
                            'course_id' =>
                                $studentAssignment->student_course_id,
                            'topic_id' => $studentAssignment->assignment_topic,
                            'assignment_code' =>
                                $studentAssignment->assignment_code,
                            'assignment_download_file' =>
                                $studentAssignment->assignment_downlod_file,
                            'assignment_type' =>
                                $studentAssignment->assignment_type,
                            'number_of_exercises' =>
                                $studentAssignment->numberOfExcersise,
                            'plagiarism' => $studentAssignment->plagreq,
                            'word_count' =>
                                $studentAssignment->wordcount ?? 1500,
                            'ref_assignment_no' =>
                                $studentAssignment->assignment_no,
                            'status' => $this->checkAssignmentStatus(
                                $studentAssignment->status
                            ),
                            'package_id' => null,
                            'created_by' => 1,
                            'updated_by' => 1,
                            'created_at' => $studentAssignment->added_date,
                            'updated_at' => $studentAssignment->modified_date
                        ]);

                        StudentAssignment::query()->create([
                            'id' => $studentAssignment->id,
                            'enrollment_id' => $enrollment->id,
                            'assignment_id' => $assignmentLibrary->id,
                            'submission_last_date' =>
                                $studentAssignment->submission_last_date,
                            'submit_counter' =>
                                $studentAssignment->resubmit_counter,
                            'status' => $studentAssignment->status,
                            'number_of_exercises' =>
                                $studentAssignment->numberOfExcersise,
                            'mandatory' => $this->checkEnrollmentRequestForCertificateStatus(
                                $studentAssignment->mandatory
                            ),
                            'created_by' => 1,
                            'updated_by' => 1,
                            'created_at' => $studentAssignment->added_date,
                            'updated_at' => $studentAssignment->modified_date
                        ]);

                        $results = DB::connection('staging')->select(
                            "select * from tbl_results where assign_id = {$studentAssignment->id}"
                        );

                        if ($results) {
                            foreach ($results as $result) {
                                $newResult = Result::query()->create([
                                    'id' => $result->id,
                                    'assignment_id' => $result->assign_id,
                                    'student_id' => $newEnrollment->student->id,
                                    'evaluator_id' => $result->evaluator_id,
                                    'status' => $this->checkResultStatus(
                                        $result->status
                                    ),
                                    'plagiarism_result' =>
                                        $result->pagreq_in_per,
                                    'plagiarism_result_file' =>
                                        $result->prag_ref_file,
                                    'submitted_date' => $result->submitted_date,
                                    'evaluation_date' => Carbon::make(
                                        $result->submitted_date
                                    )?->addDays(7),
                                    'submitted_file' => $result->submitted_file,
                                    'waive_marks' => $result->waive_marks,

                                    'feedback_file' =>
                                        $result->feedback_file_name,
                                    'feedback_file_original_name' =>
                                        $result->org_feedback_file_name,
                                    'feedback_link' =>
                                        $result->org_student_file,
                                    'mail_notification_sent_date' =>
                                        $result->mail_notification,
                                    'is_email_sent' => $this->checkResultEmailStatus(
                                        $result->is_email_sent
                                    ),
                                    'feedback_to_student' =>
                                        $result->feedback_to_student,
                                    'is_review_done' => $result->is_review_done,
                                    'bootcamp_id' => $result->bootcamp_id,
                                    'unicheck_details' =>
                                        $result->unicheck_details,
                                    'unicheck_file_details' =>
                                        $result->unicheck_file_details,
                                    'unicheck_check_details' =>
                                        $result->unicheck_check_details,
                                    'created_at' =>
                                        $studentAssignment->added_date,
                                    'updated_at' =>
                                        $studentAssignment->modified_date
                                ]);

                                $resultScores = DB::connection(
                                    'staging'
                                )->select(
                                    "select * from tbl_result_exercise_scores where result_id = {$newResult->id}"
                                );

                                if ($resultScores) {
                                    foreach ($resultScores as $score) {
                                        ResultExerciseScore::query()->create([
                                            'id' => $score->id,
                                            'result_id' => $score->result_id,
                                            'serial_number' => $score->sl_no,
                                            'full_marks' => $score->full_marks,
                                            'obtain_marks' =>
                                                $score->obtain_marks,
                                            'created_at' => $score->created_at,
                                            'updated_at' => $score->updated_at
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Enrollments migration ended ');
    }

    /**
     * @param mixed $enrollment
     * @return Builder|Model
     */
    private function getNewEnrollment(mixed $enrollment): Builder|Model
    {
        return Enrollment::query()->create([
            'id' => $enrollment->id,
            'course_id' => $enrollment->course_name_id,
            'enrollment_code' => $enrollment->enrollment_code,
            'batch_id' => $enrollment->batch_name_id,
            'status' => $this->checkEnrollmentStatus($enrollment->status),
            'bootcamp_id' => $enrollment->bootcamp_id,
            'bootcamp_name' => $enrollment->bootcamp_name,
            'course_activated' => $enrollment->isCourse_activated === 'Y',
            'enrollment_code_created_at' => $enrollment->enrollcode_created_at,
            'course_expiry_date' => $enrollment->course_expiry_date,
            'student_id' => $enrollment->student_id,
            'package_id' => $enrollment->pkg_id,
            'is_certified' => $this->checkEnrollmentCertifiedStatus(
                $enrollment->certified
            ),
            'course_plan_type_id' => $enrollment->course_plan_type_id,
            'reference_package' => $enrollment->packageRef,
            'passing_criteria' => $enrollment->passCriteria,
            'mcq_completed' => $this->checkMcqCompletedStatus(
                $enrollment->mcq_complete
            ),
            'mcq_score' => $enrollment->mcq_score,
            'certified_by' => $enrollment->certified_by,
            'certified_datetime' => $enrollment->certified_datetime,
            'certificate_file' => $enrollment->certificatFile,
            'is_passing_condition_added' =>
                $enrollment->passCondAddedInCat === 'Y',
            'request_for_certificate' => $this->checkEnrollmentRequestForCertificateStatus(
                $enrollment->reqForCertificate
            ),
            'current_percent' => $enrollment->current_percent,
            'subjective_passing_percent' => $enrollment->subPassPercent,
            'written_passing_percent' => $enrollment->wriPassPercent,
            'completed' => $enrollment->complete,
            'completed_at' => $enrollment->complete_on,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $enrollment->added_date,
            'updated_at' => $enrollment->modified_date
        ]);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkEnrollmentStatus($status): int
    {
        if ($status === 'A') {
            return Enrollment::ACTIVE;
        }
        return Enrollment::PENDING;
    }

    /**
     * @param $certified
     * @return int
     */
    private function checkEnrollmentCertifiedStatus($certified): int
    {
        if (isset($certified)) {
            if ($certified === 'Y') {
                return Enrollment::CERTIFIED;
            }
            return Enrollment::NOT_CERTIFIED;
        }
        return Enrollment::NOT_CERTIFIED;
    }

    /**
     * @param $status
     * @return int
     */
    private function checkMcqCompletedStatus($status): int
    {
        if (isset($status)) {
            if ($status === 'Y') {
                return Enrollment::MCQ_COMPLETED;
            }
            return Enrollment::MCQ_NOT_COMPLETED;
        }
        return Enrollment::MCQ_NOT_COMPLETED;
    }

    /**
     * @param $status
     * @return bool
     */
    private function checkEnrollmentRequestForCertificateStatus($status): bool
    {
        if (isset($status)) {
            return $status === 'Y';
        }
        return false;
    }

    /**
     * @param $status
     * @return int
     */
    private function checkResultStatus($status): int
    {
        if ($status === 'A') {
            return Result::ACTIVE;
        }
        if ($status === 'P') {
            return Result::PENDING;
        }
        return Result::DEACTIVE;
    }

    /**
     * @param $status
     * @return int
     */
    private function checkResultEmailStatus($status): int
    {
        if (isset($status)) {
            if ($status === 'Sent') {
                return Result::EMAIL_SENT;
            }
            return Result::EMAIL_NOT_SENT;
        }

        return Result::EMAIL_NOT_SENT;
    }

    private function classCSATFormMigrations(): void
    {
        $this->alert('Classes CSAT Form migration Started ');

        $forms = DB::connection('staging')
            ->table('tbl_class_csat_form')
            ->orderBy('id')
            ->cursor();

        foreach ($forms as $form) {
            try {
                $dbClassOccurrenceDate = DB::connection('staging')
                    ->table('tbl_class_date_relation')
                    ->where('id', '=', $form->class_date_relation_id)->first();

                if (!$dbClassOccurrenceDate) {
                    continue;
                }

                $classOccurrenceDateFormNewDataBase = ClassOccurranceDate::query()->find(
                    $form->class_date_relation_id
                );

                if (!$classOccurrenceDateFormNewDataBase) {
                    $this->createClassOccurrenceDate($dbClassOccurrenceDate);
                }

                $dbStudent = DB::connection('staging')
                    ->table('tbl_students')
                    ->where('id', '=', $form->student_id)
                    ->first();

                if (!$dbStudent) {
                    continue;
                }

                $studentFormNewDataBase = Student::query()->find(
                    $form->student_id
                );

                if (!$studentFormNewDataBase) {
                    $this->createStudent($dbStudent);
                }

                ClassCSATForm::query()->create([
                    'id' => $form->id,
                    'student_id' => $form->student_id,
                    'class_date_relation_id' => $form->class_date_relation_id,
                    'rating' => $form->rating,
                    'other_opinion' => $form->other_option,
                    'comment' => $form->comment,
                    'status' => $form->status,
                    'created_at' => $form->created_at,
                    'updated_at' => $form->created_at,
                ]);

            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes CSAT Form migration ended ');
    }

    /**
     * @param $occurrence
     * @return void
     */
    private function createClassOccurrenceDate($occurrence): void
    {
        $dbClass = DB::connection('staging')
            ->table('tbl_classes')
            ->where('id', '=', $occurrence->class_id)->first();

        if ($dbClass) {
            $classFormNewDataBase = Classes::query()->find(
                $occurrence->class_id
            );
            if (!$classFormNewDataBase) {
                $this->findClassOrCreate($dbClass);
            }
        }
        ClassOccurranceDate::query()->create([
            'id' => $occurrence->id,
            'class_id' => $occurrence->class_id,
            'occurrence_id' => $occurrence->occurrence_id,
            'class_start' => $occurrence->class_start,
            'class_end' => $occurrence->class_end,
            'uuid' => $occurrence->uuid,
            'csat_link' => $occurrence->csat_link,
            'zoom_sync' => $occurrence->zoom_sync,
            'job_id' => $occurrence->job_id,
            'manual_sync' => $occurrence->manual_sync,
            'created_at' => $occurrence->createdOn,
            'updated_at' => $occurrence->createdOn,
        ]);
    }

    /**
     * @param $class
     * @return void
     */
    public function findClassOrCreate($class): void
    {
        $dbUser = DB::connection('staging')
            ->table('tbl_users')
            ->where('id', '=', $class->created_by)
            ->first();

        if ($dbUser) {
            $userFormNewDataBase = User::query()->find(
                $class->created_by
            );
            if (!$userFormNewDataBase) {
                $this->createUser($dbUser);
            }

            Classes::query()->create([
                'id' => $class->id,
                'class_name' => $class->className,
                'duration' => $class->durations,
                'recommended_reading' => $class->reading,
                'status' => $this->checkClassesStatus($class->status),
                'zoom_id' => $class->zoom_id,
                'zoom_uuid' => $class->zoom_uuid,
                'zoom_start_url' => $class->zoom_start_url,
                'zoom_join_url' => $class->zoom_join_url,
                'zoom_password' => $class->zoom_password,
                'zoom_host_video' => $class->zoom_host_video,
                'zoom_mute_upon_entry' => $class->zoom_mute_upon_entry,
                'zoom_auto_recording' => $class->zoom_auto_recording,
                'zoom_account' => $class->zoom_account,
                'RecurrenceData' => $class->RecurrenceData,
                'created_by' => $class->created_by,
                'created_at' => $class->added_date,
                'updated_at' => $class->modified_date
            ]);
        }
    }

    private function checkClassesStatus($status)
    {
        if ($status === 'A') {
            return Classes::ONN;
        }
        return Classes::OF;
    }

    private function classCSATFormReasonMigrations(): void
    {
        $this->alert('Classes CSAT Form Reasons migration Started ');

        $reasons = DB::connection('staging')
            ->table('tbl_class_csat_form_reason')
            ->orderBy('id')
            ->cursor();

        foreach ($reasons as $reason) {
            try {
                $this->createClassCSATFormReason($reason);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes CSAT Form Reasons migration ended ');
    }

    /**
     * @param $reason
     * @return void
     */
    private function createClassCSATFormReason($reason): void
    {
        ClassCSATFormReason::query()->create([
            'id' => $reason->id,
            'question' => $reason->question,
            'parent_id' => $reason->parent_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function classCsatFormReasonMappingMigrations(): void
    {
        $this->alert('Classes CSAT Form Reason Mapping migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_csat_form_reason_maping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                $dbClassCSATForm = DB::connection('staging')
                    ->table('tbl_class_csat_form')
                    ->where('id', '=', $mapping->csat_id)->first();

                if (!$dbClassCSATForm) {
                    continue;
                }

                $classCSATFormFormNewDataBase = ClassCSATForm::query()->find(
                    $mapping->csat_id
                );

                if (!$classCSATFormFormNewDataBase) {
                    $this->createClassCSATForm($dbClassCSATForm);
                }

                $dbClassCSATFormReason = DB::connection('staging')
                    ->table('tbl_class_csat_form_reason')
                    ->where('id', '=', $mapping->reason_id)
                    ->first();

                if (!$dbClassCSATFormReason) {
                    continue;
                }

                $classCSATFormReasonFromNewDataBase = ClassCSATFormReason::query()->find(
                    $mapping->reason_id
                );

                if (!$classCSATFormReasonFromNewDataBase) {
                    $this->createClassCSATFormReason($dbClassCSATFormReason);
                }

                ClassCSATFormReasonMaping::query()->create([
                    'id' => $mapping->id,
                    'csat_id' => $mapping->csat_id,
                    'reason_id' => $mapping->reason_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes CSAT Form Reason Mapping migration ended ');
    }

    /**
     * @param $form
     * @return void
     */
    private function createClassCSATForm($form): void
    {
        $dbClassOccurrenceDate = DB::connection('staging')
            ->table('tbl_class_date_relation')
            ->where('id', '=', $form->class_date_relation_id)->first();

        if ($dbClassOccurrenceDate) {
            $classOccurrenceDateFormNewDataBase = ClassOccurranceDate::query()->find(
                $form->class_date_relation_id
            );

            if (!$classOccurrenceDateFormNewDataBase) {
                $this->createClassOccurrenceDate($dbClassOccurrenceDate);
            }

            $dbStudent = DB::connection('staging')
                ->table('tbl_students')
                ->where('id', '=', $form->student_id)
                ->first();

            if ($dbStudent) {
                $studentFormNewDataBase = Student::query()->find(
                    $form->student_id
                );

                if (!$studentFormNewDataBase) {
                    $this->createStudent($dbStudent);
                }
            }
        }

        ClassCSATForm::query()->create([
            'id' => $form->id,
            'student_id' => $form->student_id,
            'class_date_relation_id' => $form->class_date_relation_id,
            'rating' => $form->rating,
            'other_opinion' => $form->other_option,
            'comment' => $form->comment,
            'status' => $form->status,
            'created_at' => $form->created_at,
            'updated_at' => $form->created_at,
        ]);
    }

    private function classCourseMappingMigrations(): void
    {
        $this->alert('Classes Course migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_course_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $mapping->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFromNewDataBase = Classes::query()->find(
                    $mapping->class_id
                );

                if (!$classFromNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                $dbCourse = DB::connection('staging')
                    ->table('tbl_course')
                    ->where('id', '=', $mapping->course_id)
                    ->first();

                if (!$dbCourse) {
                    continue;
                }

                $courseFromNewDataBase = Course::query()->find(
                    $mapping->course_id
                );

                if (!$courseFromNewDataBase) {
                    $this->createCourse($dbCourse);
                }

                ClassCourseMapping::query()->create([
                    'id' => $mapping->id,
                    'class_id' => $mapping->class_id,
                    'course_id' => $mapping->course_id,
                    'created_at' => $mapping->added_date,
                    'updated_at' => $mapping->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Course migration ended ');
    }

    private function classBatchMappingMigrations(): void
    {
        $this->alert('Classes Batch migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_batch_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                $dbClassCourse = DB::connection('staging')
                    ->table('tbl_class_course_mapping')
                    ->where('id', '=', $mapping->class_course_map_id)->first();

                if (!$dbClassCourse) {
                    continue;
                }

                $classCourseMappingFromNewDataBase = ClassCourseMapping::query()->find(
                    $mapping->class_course_map_id
                );

                if (!$classCourseMappingFromNewDataBase) {
                    $this->createClassCourseMapping($dbClassCourse);
                }

                $dbBatch = DB::connection('staging')
                    ->table('tbl_batch')
                    ->where('id', '=', $mapping->batch_id)
                    ->first();

                if (!$dbBatch) {
                    continue;
                }

                $batchFromNewDataBase = CourseBatch::query()->find(
                    $mapping->batch_id
                );

                if (!$batchFromNewDataBase) {
                    $this->createBatch($dbBatch);
                }

                ClassCourseBatch::query()->create([
                    'id' => $mapping->id,
                    'class_course_mapping_id' => $mapping->class_course_map_id,
                    'batch_id' => $mapping->batch_id,
                    'created_at' => $mapping->added_date,
                    'updated_at' => $mapping->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Batch migration ended ');
    }

    /**
     * @param $mapping
     * @return void
     */
    private function createClassCourseMapping($mapping): void
    {
        $dbClass = DB::connection('staging')
            ->table('tbl_classes')
            ->where('id', '=', $mapping->class_id)->first();

        if ($dbClass) {
            $classFromNewDataBase = Classes::query()->find(
                $mapping->class_id
            );

            if (!$classFromNewDataBase) {
                $this->findClassOrCreate($dbClass);
            }
            $dbCourse = DB::connection('staging')
                ->table('tbl_course')
                ->where('id', '=', $mapping->course_id)
                ->first();

            if ($dbCourse) {
                $courseFromNewDataBase = Course::query()->find(
                    $mapping->course_id
                );

                if (!$courseFromNewDataBase) {
                    $this->createCourse($dbCourse);
                }

                ClassCourseMapping::query()->create([
                    'id' => $mapping->id,
                    'class_id' => $mapping->class_id,
                    'course_id' => $mapping->course_id,
                    'created_at' => $mapping->added_date,
                    'updated_at' => $mapping->added_date
                ]);
            }
        }
    }

    private function classTopicAndTypeMappingMigrations(): void
    {
        $this->alert('Classes Topic and Type mapping migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_type_topic_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $mapping->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFromNewDataBase = Classes::query()->find(
                    $mapping->class_id
                );

                if (!$classFromNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                ClassTopicAndType::query()->create([
                    'id' => $mapping->id,
                    'class_id' => $mapping->class_id,
                    'type' => $mapping->type,
                    'topic' => $mapping->topic,
                    'created_at' => $mapping->added_date,
                    'updated_at' => $mapping->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Topic and Type mapping migration ended ');
    }

    private function PackageEnrollmentsMigrations(): void
    {
        $this->alert('Package Enrollments migration Started ');

        $packageEnrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->where(function (\Illuminate\Database\Query\Builder $builder) {
                $builder
                    ->whereNotNull('pkg_id')
                    //                    ->where('pkg_id', '=', 1)
                    ->where('course_type', '=', 'M');
            })
            ->cursor();

        foreach ($packageEnrollments as $enrollment) {
            try {
                $packageCourses = DB::connection('staging')->select(
                    "select * from tbl_pkg_course_mapping WHERE pkg_id = {$enrollment->pkg_id}"
                );

                $student = DB::connection('staging')->select(
                    "select * from tbl_students where id = {$enrollment->student_id} LIMIT 1"
                );

                if ($student !== null) {
                    $this->createStudent($student[0]);
                }
                if ($packageCourses) {
                    foreach ($packageCourses as $course) {
                        $newPackageEnrollment = Enrollment::query()->create([
                            'course_id' => $course->course_id,
                            'status' => $this->checkEnrollmentStatus(
                                $enrollment->status
                            ),
                            'bootcamp_id' => $enrollment->bootcamp_id,
                            'bootcamp_name' => $enrollment->bootcamp_name,
                            'course_activated' =>
                                $enrollment->isCourse_activated === 'Y',
                            'enrollment_code_created_at' =>
                                $enrollment->enrollcode_created_at,
                            'course_expiry_date' =>
                                $enrollment->course_expiry_date,
                            'student_id' => $enrollment->student_id,
                            'package_id' => $enrollment->pkg_id,
                            'is_certified' => $this->checkEnrollmentCertifiedStatus(
                                $enrollment->certified
                            ),
                            'course_plan_type_id' =>
                                $enrollment->course_plan_type_id,
                            'reference_package' => $enrollment->packageRef,
                            'passing_criteria' => $enrollment->passCriteria,
                            'mcq_completed' => $this->checkMcqCompletedStatus(
                                $enrollment->mcq_complete
                            ),
                            'mcq_score' => $enrollment->mcq_score,
                            'certified_by' => $enrollment->certified_by,
                            'certified_datetime' =>
                                $enrollment->certified_datetime,
                            'certificate_file' => $enrollment->certificatFile,
                            'is_passing_condition_added' =>
                                $enrollment->passCondAddedInCat === 'Y',
                            'request_for_certificate' => $this->checkEnrollmentRequestForCertificateStatus(
                                $enrollment->reqForCertificate
                            ),
                            'current_percent' => $enrollment->current_percent,
                            'subjective_passing_percent' =>
                                $enrollment->subPassPercent,
                            'written_passing_percent' =>
                                $enrollment->wriPassPercent,
                            'completed' => $enrollment->complete,
                            'completed_at' => $enrollment->complete_on,
                            'created_by' => 1,
                            'updated_by' => 1,
                            'created_at' => $enrollment->added_date,
                            'updated_at' => $enrollment->modified_date
                        ]);

                        $newPackageEnrollment->update([
                            'enrollment_code' => app(
                                EnrollmentController::class
                            )->generateEnrollmentCodeForPackage(
                                $newPackageEnrollment->id
                            )
                        ]);

                        $libraryAssignments = DB::connection('staging')->select(
                            "select * from tbl_course_assignment_mapping where course_id = {$course->course_id}"
                        );

                        if ($libraryAssignments) {
                            foreach ($libraryAssignments as $data) {
                                $this->createStudentAssignment($newPackageEnrollment, $data);

                                $results = DB::connection('staging')
                                    ->table('tbl_results')
                                    ->where(function (
                                        \Illuminate\Database\Query\Builder $builder
                                    ) use ($data, $newPackageEnrollment) {
                                        $builder
                                            ->whereNotNull('package_id')
                                            ->where(
                                                'student_id',
                                                '=',
                                                $newPackageEnrollment->student_id
                                            )
                                            ->where(
                                                'assign_id',
                                                '=',
                                                $data->id
                                            );
                                    })
                                    ->cursor();

                                if ($results) {
                                    foreach ($results as $result) {
                                        $newResult = Result::query()->create([
                                            'id' => $result->id,
                                            'assignment_id' =>
                                                $result->assign_id,
                                            'student_id' =>
                                                $newPackageEnrollment->student
                                                    ->id,
                                            'evaluator_id' =>
                                                $result->evaluator_id,
                                            'status' => $this->checkResultStatus(
                                                $result->status
                                            ),
                                            'plagiarism_result' =>
                                                $result->pagreq_in_per,
                                            'plagiarism_result_file' =>
                                                $result->prag_ref_file,
                                            'submitted_date' =>
                                                $result->submitted_date,
                                            'evaluation_date' => Carbon::make(
                                                $result->submitted_date
                                            )?->addDays(7),
                                            'submitted_file' =>
                                                $result->submitted_file,
                                            'waive_marks' =>
                                                $result->waive_marks,

                                            'feedback_file' =>
                                                $result->feedback_file_name,
                                            'feedback_file_original_name' =>
                                                $result->org_feedback_file_name,
                                            'feedback_link' =>
                                                $result->org_student_file,
                                            'mail_notification_sent_date' =>
                                                $result->mail_notification,
                                            'is_email_sent' => $this->checkResultEmailStatus(
                                                $result->is_email_sent
                                            ),
                                            'feedback_to_student' =>
                                                $result->feedback_to_student,
                                            'is_review_done' =>
                                                $result->is_review_done,
                                            'bootcamp_id' =>
                                                $result->bootcamp_id,
                                            'unicheck_details' =>
                                                $result->unicheck_details,
                                            'unicheck_file_details' =>
                                                $result->unicheck_file_details,
                                            'unicheck_check_details' =>
                                                $result->unicheck_check_details,
                                            'created_at' => $result->added_date,
                                            'updated_at' =>
                                                $result->modified_date
                                        ]);

                                        $resultScores = DB::connection(
                                            'staging'
                                        )
                                            ->table(
                                                'tbl_result_exercise_scores'
                                            )
                                            ->where('result_id', $newResult->id)
                                            ->cursor();

                                        if ($resultScores) {
                                            foreach ($resultScores as $score) {
                                                ResultExerciseScore::query()->create(
                                                    [
                                                        'id' => $score->id,
                                                        'result_id' =>
                                                            $score->result_id,
                                                        'serial_number' =>
                                                            $score->sl_no,
                                                        'full_marks' =>
                                                            $score->full_marks,
                                                        'obtain_marks' =>
                                                            $score->obtain_marks,
                                                        'created_at' =>
                                                            $score->created_at,
                                                        'updated_at' =>
                                                            $score->updated_at
                                                    ]
                                                );
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Package Enrollments migration ended ');
    }

    private function projectsMigrations(): void
    {
        $this->alert('Project migration Started ');

        $projects = DB::connection('staging')
            ->table('tbl_project')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($projects as $project) {
            try {
                Project::query()->create([
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' =>
                        $project->status === 'A'
                            ? Project::STATUS_ACTIVE
                            : Project::STATUS_PENDING,
                    'course_id' => $project->courseId,
                    'batch_id' => $project->batchId,
                    'kan_project_id' => $project->kan_project_id,
                    'kan_group_id' => $project->kan_group_id,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $project->added_date,
                    'updated_at' => $project->modified_date
                ]);

                if (!is_null($project->mentor)) {
                    $mentors_ids = explode(',', $project->mentor);
                    foreach ($mentors_ids as $id) {
                        $user = User::query()->find($id);
                        if ($user) {
                            ProjectMentor::query()->create([
                                'project_id' => $project->id,
                                'mentor_id' => $user->id,
                                'created_at' => $project->added_date,
                                'updated_at' => $project->modified_date
                            ]);
                        }
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Project migration ended ');
    }

    private function projectCategoriesMigrations(): void
    {
        $this->alert('Project Categories migration Started ');

        $projects = DB::connection('staging')
            ->table('tbl_project_category')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($projects as $project) {
            try {
                ProjectCategory::query()->create([
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' =>
                        $project->status === 'A'
                            ? ProjectCategory::STATUS_ACTIVE
                            : Project::STATUS_PENDING,
                    'created_at' => $project->added_date,
                    'updated_at' => $project->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Project Categories migration ended ');
    }

    private function notificationCategoriesMigrations(): void
    {
        $this->alert('Notifications Categories migration Started ');

        $categories = DB::connection('staging')
            ->table('tbl_notification_category')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($categories as $category) {
            try {
                NotificationCategory::query()->create([
                    'id' => $category->id,
                    'title' => $category->title,
                    'colour' => $category->colour,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $category->created_at,
                    'updated_at' => $category->updated_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Categories migration ended ');
    }

    private function notificationChannelsMigrations(): void
    {
        $this->alert('Notifications Channels migration Started ');

        $channels = DB::connection('staging')
            ->table('tbl_notification_channel')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($channels as $channel) {
            try {
                NotificationChannel::query()->create([
                    'id' => $channel->id,
                    'title' => $channel->title,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $channel->created_at,
                    'updated_at' => $channel->updated_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Channels migration ended ');
    }

    private function notificationTagsMigrations(): void
    {
        $this->alert('Notifications Tags migration Started ');

        $tags = DB::connection('staging')
            ->table('tbl_notification_tags')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($tags as $tag) {
            try {
                NotificationTags::query()->create([
                    'id' => $tag->id,
                    'title' => $tag->title,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $tag->created_at,
                    'updated_at' => $tag->updated_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Tags migration ended ');
    }

    private function notificationsMigrations(): void
    {
        $this->alert('Notifications migration Started ');

        $notifications = DB::connection('staging')
            ->table('tbl_notifications')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($notifications as $notification) {
            try {
                $this->createNotification($notification);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications migration ended ');
    }

    /**
     * @param $notification
     * @return void
     */
    private function createNotification($notification): void
    {
        Notification::query()->create([
            'id' => $notification->id,
            'title' => $notification->title,
            'content' => $notification->content,
            'category_id' =>
                $notification->category_id === 5
                    ? 4
                    : $notification->category_id,
            'scheduled_time' => $notification->scheduled_time,
            'sent_at' => $notification->sent_at,
            'new_comments' => $notification->new_comments,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $notification->created_at,
            'updated_at' => $notification->updated_at
        ]);
    }

    private function notificationTagsMappingMigrations(): void
    {
        $this->alert('Notifications Tags Mapping migration Started ');

        $tags = DB::connection('staging')
            ->table('tbl_notification_tags_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($tags as $tag) {
            try {
                $notification = DB::connection('staging')->select(
                    "select * from tbl_notifications where id = {$tag->notification_id} LIMIT 1"
                );
                if ($notification) {
                    $notificationFromDatabase = Notification::query()->find(
                        $tag->notification_id
                    );
                    if (!$notificationFromDatabase) {
                        $this->createNotification($notification[0]);
                    }

                    NotificationTag::query()->create([
                        'id' => $tag->id,
                        'notification_id' => $tag->notification_id,
                        'tag_id' => $tag->tag_id,
                        'created_at' => $tag->created_at,
                        'updated_at' => $tag->created_at
                    ]);
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Tags Mapping migration ended ');
    }

    private function notificationUsersMappingMigrations(): void
    {
        $this->alert('Notifications Users Mapping migration Started ');

        $users = DB::connection('staging')
            ->table('tbl_notification_users_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($users as $user) {
            try {
                $dbNotification = DB::connection('staging')->select(
                    "select * from tbl_notifications where id = {$user->notification_id} LIMIT 1"
                );

                if (count($dbNotification) === 0) {
                    continue;
                }

                $notificationFromDatabase = Notification::query()->find(
                    $user->notification_id
                );

                if (!$notificationFromDatabase) {
                    $this->createNotification($dbNotification[0]);
                }

                $dbStudent = DB::connection('staging')->select(
                    "select * from tbl_students where id = {$user->to_user} LIMIT 1"
                );

                if (count($dbStudent) === 0) {
                    continue;
                }

                $studentFormNewDataBase = Student::query()->find(
                    $user->to_user
                );

                if (!$studentFormNewDataBase) {
                    $this->createStudent($dbStudent[0]);
                }

                NotificationUser::query()->create([
                    'id' => $user->id,
                    'notification_id' => $user->notification_id,
                    'user_id' => $user->to_user,
                    'read_at' => $user->read_at,
                    'new_comments' => $user->new_comments,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Users Mapping migration ended ');
    }

    private function notificationCommentsMigrations(): void
    {
        $this->alert('Notifications Comments migration Started ');

        $comments = DB::connection('staging')
            ->table('tbl_notification_comments')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($comments as $comment) {
            try {
                $dbNotification = DB::connection('staging')->select(
                    "select * from tbl_notifications where id = {$comment->notification_id} LIMIT 1"
                );

                if (count($dbNotification) === 0) {
                    continue;
                }

                $notificationFromDatabase = Notification::query()->find(
                    $comment->notification_id
                );

                if (!$notificationFromDatabase) {
                    $this->createNotification($dbNotification[0]);
                }

                if ($comment->user_type === 'Admin') {
                    $dbUser = DB::connection('staging')->select(
                        "select * from tbl_users where id = {$comment->created_by} LIMIT 1"
                    );

                    if (count($dbUser) === 0) {
                        continue;
                    }

                    $userFormNewDataBase = User::query()->find(
                        $comment->created_by
                    );

                    if (!$userFormNewDataBase) {
                        $this->createUser($dbUser[0]);
                    }
                } else {
                    $dbStudent = DB::connection('staging')->select(
                        "select * from tbl_students where id = {$comment->created_by} LIMIT 1"
                    );

                    if (count($dbStudent) === 0) {
                        continue;
                    }

                    $studentFormNewDataBase = Student::query()->find(
                        $comment->created_by
                    );

                    if (!$studentFormNewDataBase) {
                        $this->createStudent($dbStudent[0]);
                    }
                }

                NotificationComment::query()->create([
                    'id' => $comment->id,
                    'notification_id' => $comment->notification_id,
                    'parent_id' => $comment->parent_id,
                    'comment' => $comment->comment,
                    'user_type' => $comment->user_type,
                    'created_by' => $comment->created_by,
                    'deleted_by' => $comment->deleted_by,
                    'created_at' => $comment->created_at,
                    'updated_at' => $comment->updated_at,
                    'deleted_at' => $comment->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Comments migration ended ');
    }

    private function classesMigrations(): void
    {
        $this->alert('Classes migration Started ');

        $classes = DB::connection('staging')
            ->table('tbl_classes')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($classes as $class) {
            try {
                $dbUser = DB::connection('staging')->select(
                    "select * from tbl_users where id = {$class->created_by} LIMIT 1"
                );

                if (count($dbUser) === 0) {
                    continue;
                }

                $userFormNewDataBase = User::query()->find(
                    $class->created_by
                );

                if (!$userFormNewDataBase) {
                    $this->createUser($dbUser[0]);
                }

                Classes::query()->create([
                    'id' => $class->id,
                    'class_name' => $class->className,
                    'duration' => $class->durations,
                    'recommended_reading' => $class->reading,
                    'status' => $this->checkClassesStatus($class->status),
                    'zoom_id' => $class->zoom_id,
                    'zoom_uuid' => $class->zoom_uuid,
                    'zoom_start_url' => $class->zoom_start_url,
                    'zoom_join_url' => $class->zoom_join_url,
                    'zoom_password' => $class->zoom_password,
                    'zoom_host_video' => $class->zoom_host_video,
                    'zoom_mute_upon_entry' => $class->zoom_mute_upon_entry,
                    'zoom_auto_recording' => $class->zoom_auto_recording,
                    'zoom_account' => $class->zoom_account,
                    'RecurrenceData' => $class->RecurrenceData,
                    'created_by' => $class->created_by,
                    'created_at' => $class->added_date,
                    'updated_at' => $class->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes migration ended ');
    }

    private function classHostsMigrations(): void
    {
        $this->alert('Classes Hosts migration Started ');

        $hosts = DB::connection('staging')
            ->table('tbl_class_host')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($hosts as $host) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $host->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFormNewDataBase = Classes::query()->find(
                    $host->class_id
                );

                if (!$classFormNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                ClassHost::query()->create([
                    'id' => $host->id,
                    'class_id' => $host->class_id,
                    'host_name' => $host->host_name,
                    'host_email' => $host->host_email,
                    'created_at' => $host->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Hosts migration ended ');
    }

    private function classExpertsMigrations(): void
    {
        $this->alert('Classes Expert migration Started ');

        $experts = DB::connection('staging')
            ->table('tbl_class_expert')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($experts as $expert) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $expert->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFormNewDataBase = Classes::query()->find(
                    $expert->class_id
                );

                if (!$classFormNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                ClassExpert::query()->create([
                    'id' => $expert->id,
                    'class_id' => $expert->class_id,
                    'expert_name' => $expert->expert_name,
                    'expert_email' => $expert->expert_email,
                    'linkedin' => $expert->linkedin,
                    'created_at' => $expert->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Expert migration ended ');
    }

    private function classOccurrenceDateMigrations(): void
    {
        $this->alert('Class Occurrence Date migration Started ');

        $occurrences = DB::connection('staging')
            ->table('tbl_class_date_relation')
            ->orderBy('id')
            ->cursor();

        foreach ($occurrences as $occurrence) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $occurrence->class_id)
                    ->first();

                if (!$dbClass) {
                    continue;
                }

                $classFormNewDataBase = Classes::query()->find(
                    $occurrence->class_id
                );

                if (!$classFormNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                $this->createClassOccurrenceDate($occurrence);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Class Occurrence Date migration ended ');
    }

    private function classParticipantsMigrations(): void
    {
        $this->alert('Classes Participants migration Started ');

        $participants = DB::connection('staging')
            ->table('tbl_classes_participants')
            ->orderBy('id')
            ->cursor();

        foreach ($participants as $participant) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $participant->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFormNewDataBase = Classes::query()->find(
                    $participant->class_id
                );

                if (!$classFormNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                $dbStudent = DB::connection('staging')
                    ->table('tbl_students')
                    ->where('id', '=', $participant->student_id)
                    ->first();

                if (!$dbStudent) {
                    continue;
                }

                $studentFormNewDataBase = Student::query()->find(
                    $participant->student_id
                );

                if (!$studentFormNewDataBase) {
                    $this->createStudent($dbStudent);
                }

                ClassParticipants::query()->create([
                    'id' => $participant->id,
                    'student_id' => $participant->student_id,
                    'zoom_meetng_id' => $participant->zoom_meetng_id,
                    'class_id' => $participant->class_id,
                    'zoom_user_id' => $participant->zoom_user_id,
                    'name' => $participant->name,
                    'email' => $participant->email,
                    'join_time' => $participant->join_time,
                    'leave_time' => $participant->leave_time,
                    'duration' => $participant->duration,
                    'is_attended' => $participant->is_attended,
                    'classDate' => $participant->classDate,
                    'filled_up_csat' => $participant->filled_up_csat,
                    'created_at' => $participant->classDate,
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Participants migration ended ');
    }

    private function classPackagesMigrations(): void
    {
        $this->alert('Classes Package migration Started ');

        $packages = DB::connection('staging')
            ->table('tbl_class_pkg_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($packages as $package) {
            try {
                $dbClass = DB::connection('staging')
                    ->table('tbl_classes')
                    ->where('id', '=', $package->class_id)->first();

                if (!$dbClass) {
                    continue;
                }

                $classFormNewDataBase = Classes::query()->find(
                    $package->class_id
                );

                if (!$classFormNewDataBase) {
                    $this->findClassOrCreate($dbClass);
                }

                ClassPackage::query()->create([
                    'id' => $package->id,
                    'class_id' => $package->class_id,
                    'package_id' => $package->pkg_id,
                    'created_at' => $package->added_date,
                    'updated_at' => $package->added_date,
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Package migration ended ');
    }

    private function projectTaskStudentFilesMigrations(): void
    {
        $this->alert('Project Task Student Files migration Started ');

        $files = DB::connection('staging')
            ->table('tbl_student_task_file_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($files as $file) {
            try {
                $student = DB::connection('staging')->select(
                    "select * from tbl_students where id = {$file->stu_id} LIMIT 1"
                );

                if ($student !== null) {
                    $this->createStudent($student[0]);
                    ProjectTaskStudentFiles::query()->create([
                        'id' => $file->id,
                        'student_id' => $file->stu_id,
                        'file_id' => $file->file_id,
                        'file_name' => $file->file_name,
                        'created_at' => $file->added_date,
                        'updated_at' => $file->added_date
                    ]);
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Project Task Student Files migration ended ');
    }

    /**
     * @param Model|Builder $newPackageEnrollment
     * @param mixed $data
     * @return void
     */
    private function createStudentAssignment(Model|Builder $newPackageEnrollment, mixed $data): void
    {
        $dbAssignment = DB::connection('staging')
            ->table('tbl_course_assignment_mapping')
            ->where('id', '=', $data->id)->first();

        if ($dbAssignment) {
            $topicFormNewDataBase = Assignment::query()->find(
                $data->id
            );

            if (!$topicFormNewDataBase) {
                $this->createAssignment($dbAssignment);
            }
        }

        StudentAssignment::query()->create([
            'enrollment_id' =>
                $newPackageEnrollment->id,
            'assignment_id' => $data->id,
            'submit_counter' => 1,
            'status' =>
                StudentAssignment::STATUS_ACTIVE,
            'number_of_exercises' => 2,
            'mandatory' => $this->checkEnrollmentRequestForCertificateStatus(
                $data->mandatory
            ),
            'created_by' => 1,
            'updated_by' => 1
        ]);
    }

    /**
     * @param $assignment
     * @return void
     */
    private function createAssignment($assignment): void
    {
        $dbCourse = DB::connection('staging')
            ->table('tbl_course')
            ->where('id', '=', $assignment->course_id)
            ->first();

        if ($dbCourse) {
            $courseFromNewDataBase = Course::query()->find(
                $assignment->course_id
            );

            if (!$courseFromNewDataBase) {
                $this->createCourse($dbCourse);
            }

            $dbTopic = DB::connection('staging')
                ->table('tbl_topic_master')
                ->where('id', '=', $assignment->assignment_topic)->first();

            if ($dbTopic) {
                $topicFormNewDataBase = Topic::query()->find(
                    $assignment->assignment_topic
                );

                if (!$topicFormNewDataBase) {
                    $this->createTopic($dbTopic);
                }

                Assignment::query()->create([
                    'id' => $assignment->id,
                    'course_id' => $assignment->course_id,
                    'topic_id' => $assignment->assignment_topic,
                    'assignment_code' => $assignment->assignment_code,
                    'assignment_download_file' =>
                        $assignment->assignment_download_file,
                    'assignment_type' => $assignment->assignment_type,
                    'number_of_exercises' => 2,
                    'plagiarism' => $assignment->plagreq,
                    'word_count' => $assignment->wordcount,
                    'ref_assignment_no' => $assignment->assignment_no,
                    'status' => $this->checkAssignmentStatus(
                        $assignment->status
                    ),
                    'package_id' => null,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $assignment->added_date,
                    'updated_at' => $assignment->modified_date
                ]);
            }
        }
    }
}
