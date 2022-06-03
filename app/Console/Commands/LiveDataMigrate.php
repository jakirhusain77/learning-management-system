<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Modules\Assignment\Entities\Assignment;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassHost;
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

        // Migrate Assignment Library
        $this->assignmentLibraryMigrations();

        //        // Migrate Students
        //        $this->studentMigrations();

        // Migrate Enrollments
        $this->enrollmentsMigrations();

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

        return 0;
    }

    private function migrateUserRole(): void
    {
        echo "User Category/Role Started \n";
        $roles = DB::connection('staging')->select(
            'select * from tbl_user_category ORDER BY id ASC'
        );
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
        echo "User Category/Role ended \n";
    }

    private function countryMigration(): void
    {
        echo "Country migration started \n";
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        echo "Country migration ended \n";
    }

    private function migrateUser(): void
    {
        // User table Migration
        echo "User Table Migration Started \n";
        $users = DB::connection('staging')->select(
            'select * from tbl_users ORDER BY id ASC'
        );
        foreach ($users as $user) {
            try {
                $this->createUser($user);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "User Table Migration End \n";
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
        echo "Course Category Started \n";

        $courseCategories = DB::connection('staging')->select(
            'select * from tbl_course_category ORDER BY id ASC'
        );

        CourseCategory::query()->create([
            'parent_id' => null,
            'category_name' => 'Bootcamp Written Assignment',
            'status' => 1,
            'created_by' => 1
        ]);
        foreach ($courseCategories as $category) {
            try {
                CourseCategory::query()->create([
                    'parent_id' => $category->id_parent,
                    'category_name' => $category->category_name,
                    'status' => $this->checkCourseCategoryStatus(
                        $category->status
                    ),
                    'created_by' => 1
                ]);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Course Category ended \n";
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
        echo "Batch migration Started \n";

        $batches = DB::connection('staging')->select(
            'select * from tbl_batch ORDER BY id ASC'
        );

        foreach ($batches as $batch) {
            try {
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
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Batch migration ended \n";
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
        echo "Course migration Started \n";

        $courses = DB::connection('staging')->select(
            'select * from tbl_course ORDER BY id ASC'
        );

        foreach ($courses as $course) {
            try {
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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Course migration ended \n";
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
        echo "Topics migration Started \n";

        $topics = DB::connection('staging')->select(
            'select * from tbl_topic_master ORDER BY id ASC LIMIT 3000'
        );

        foreach ($topics as $topic) {
            try {
                Topic::query()->create([
                    'id' => $topic->id,
                    'title' => $topic->topic_name,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $topic->added_date,
                    'updated_at' => $topic->modified_date
                ]);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Topics migration ended \n";
    }

    private function packageMigrations(): void
    {
        echo "Package migration Started \n";

        $packages = DB::connection('staging')->select(
            'select * from tbl_package_master ORDER BY id ASC'
        );

        foreach ($packages as $package) {
            try {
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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Package migration ended \n";
    }

    private function packageCourseMappingMigrations(): void
    {
        echo "Package Course Mapping migration Started \n";

        $packageCourseMappings = DB::connection('staging')->select(
            'select * from tbl_pkg_course_mapping ORDER BY id ASC'
        );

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Package Course Mapping migration ended \n";
    }

    private function assignmentLibraryMigrations(): void
    {
        echo "Assignment Library migration Started \n";

        $assignments = DB::connection('staging')->select(
            'select * from tbl_course_assignment_mapping ORDER BY id ASC'
        );

        foreach ($assignments as $assignment) {
            try {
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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Assignment Library migration ended \n";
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

    private function enrollmentsMigrations(): void
    {
        echo "Enrollments migration Started \n";

        $enrollments = DB::connection('staging')->select(
            'select * from tbl_student_course_batch where pkg_id IS NULL ORDER BY id ASC LIMIT 10'
        );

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Enrollments migration ended \n";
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

    private function PackageEnrollmentsMigrations(): void
    {
        echo "Package Enrollments migration Started \n";

        $packageEnrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->where(function (\Illuminate\Database\Query\Builder $builder) {
                $builder
                    ->whereNotNull('pkg_id')
                    //                    ->where('pkg_id', '=', 1)
                    ->where('course_type', '=', 'M');
            })
            ->get();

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
                                    ->get();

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
                                            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Package Enrollments migration ended \n";
    }

    private function projectsMigrations(): void
    {
        echo "Project migration Started \n";

        $projects = DB::connection('staging')
            ->table('tbl_project')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Project migration ended \n";
    }

    private function projectCategoriesMigrations(): void
    {
        echo "Project Categories migration Started \n";

        $projects = DB::connection('staging')
            ->table('tbl_project_category')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Project Categories migration ended \n";
    }

    private function notificationCategoriesMigrations(): void
    {
        echo "Notifications Categories migration Started \n";

        $categories = DB::connection('staging')
            ->table('tbl_notification_category')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Categories migration ended \n";
    }

    private function notificationChannelsMigrations(): void
    {
        echo "Notifications Channels migration Started \n";

        $channels = DB::connection('staging')
            ->table('tbl_notification_channel')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Channels migration ended \n";
    }

    private function notificationTagsMigrations(): void
    {
        echo "Notifications Tags migration Started \n";

        $tags = DB::connection('staging')
            ->table('tbl_notification_tags')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Tags migration ended \n";
    }

    private function notificationsMigrations(): void
    {
        echo "Notifications migration Started \n";

        $notifications = DB::connection('staging')
            ->table('tbl_notifications')
            ->orderBy('id', 'ASC')
            ->limit(50)
            ->get();

        foreach ($notifications as $notification) {
            try {
                $this->createNotification($notification);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications migration ended \n";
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
        echo "Notifications Tags Mapping migration Started \n";

        $tags = DB::connection('staging')
            ->table('tbl_notification_tags_mapping')
            ->orderBy('id', 'ASC')
            ->limit(10)
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Tags Mapping migration ended \n";
    }

    private function notificationUsersMappingMigrations(): void
    {
        echo "Notifications Users Mapping migration Started \n";

        $users = DB::connection('staging')
            ->table('tbl_notification_users_mapping')
            ->orderBy('id', 'ASC')
            ->limit(10)
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Users Mapping migration ended \n";
    }

    private function notificationCommentsMigrations(): void
    {
        echo "Notifications Comments migration Started \n";

        $comments = DB::connection('staging')
            ->table('tbl_notification_comments')
            ->orderBy('id', 'ASC')
            ->limit(10)
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Notifications Comments migration ended \n";
    }

    private function classesMigrations(): void
    {
        echo "Classes migration Started \n";

        $classes = DB::connection('staging')
            ->table('tbl_classes')
            ->orderBy('id', 'ASC')
            ->limit(10)
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Classes migration ended \n";
    }

    private function checkClassesStatus($status)
    {
        if ($status === 'A') {
            return Classes::ONN;
        }
        return Classes::OF;
    }

    private function classHostsMigrations(): void
    {
        echo "Classes Hosts migration Started \n";

        $hosts = DB::connection('staging')
            ->table('tbl_class_host')
            ->orderBy('id', 'ASC')
            ->limit(10)
            ->get();

        foreach ($hosts as $host) {
            try {
                $dbClass = DB::connection('staging')->select(
                    "select * from tbl_classes where id = {$host->class_id} LIMIT 1"
                );

                if (count($dbClass) === 0) {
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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Classes Hosts migration ended \n";
    }

    public function findClassOrCreate($class)
    {
        $dbUser = DB::connection('staging')->select(
            "select * from tbl_users where id = {$class[0]->created_by} LIMIT 1"
        );

        $userFormNewDataBase = User::query()->find(
            $class[0]->created_by
        );

        if (!$userFormNewDataBase) {
            $this->createUser($dbUser[0]);
        }

        Classes::query()->create([
            'id' => $class[0]->id,
            'class_name' => $class[0]->className,
            'duration' => $class[0]->durations,
            'recommended_reading' => $class[0]->reading,
            'status' => $this->checkClassesStatus($class[0]->status),
            'zoom_id' => $class[0]->zoom_id,
            'zoom_uuid' => $class[0]->zoom_uuid,
            'zoom_start_url' => $class[0]->zoom_start_url,
            'zoom_join_url' => $class[0]->zoom_join_url,
            'zoom_password' => $class[0]->zoom_password,
            'zoom_host_video' => $class[0]->zoom_host_video,
            'zoom_mute_upon_entry' => $class[0]->zoom_mute_upon_entry,
            'zoom_auto_recording' => $class[0]->zoom_auto_recording,
            'zoom_account' => $class[0]->zoom_account,
            'RecurrenceData' => $class[0]->RecurrenceData,
            'created_by' => $class[0]->created_by,
            'created_at' => $class[0]->added_date,
            'updated_at' => $class[0]->modified_date
        ]);
    }

    private function projectTaskStudentFilesMigrations(): void
    {
        echo "Project Task Student Files migration Started \n";

        $files = DB::connection('staging')
            ->table('tbl_student_task_file_mapping')
            ->orderBy('id', 'ASC')
            ->get();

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
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Project Task Student Files migration ended \n";
    }

    private function studentMigrations(): void
    {
        echo "Students migration Started \n";

        $students = DB::connection('staging')->select(
            'select * from tbl_students ORDER BY id ASC'
        );

        foreach ($students as $student) {
            try {
                $this->createStudent($student);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "Students migration ended \n";
    }
}
