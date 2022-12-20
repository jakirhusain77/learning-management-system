<?php

namespace App\Console\Commands\LiveDbSeeding;

use App\MigrationsHelpers\TopicMigration;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AssignmentCSATFormReasonsSeeder;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CoursePlanTypeSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EvaluatorCSATFormReasonSeeder;
use Database\Seeders\PermissionSeederForLiveDataMigration;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Entities\CourseBook;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassHost;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassPackage;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\InternalNotes\Entities\InternalNotesHistory;
use Modules\InternalNotes\Entities\StudentInternalNotes;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\PackageNotification;
use Modules\NPS\Entities\NPSFormReason;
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
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Entities\TopicDocDetail;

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
        $this->displayMemoryUses('Starting Migration');

        // User Role
        $this->migrateUserRole();

        //Country table Migration
        $this->countryMigration();

        //Permissions table Migration
        $this->permissionsMigration();

        //Assignment C S A T Form Reason Migration
        $this->assignmentCSATFormReasonMigration();

        //Evaluator Csat Form Reason Migration
        $this->evaluatorCsatFormReasonMigration();

        //Nps Form Reason Migration
        $this->npsFormReasonMigration();

        // State table Migration
        $this->stateMigration();

        // User table Migration
        $this->migrateUser();

        // State table Migration
        $this->tagMigration();

        //Course plan type table Migration
        $this->coursePlanTypeMigration();

        //Migrate Course Category
        $this->courseCategoryMigrate();

        // Course Category Criteria Migrate
        $this->courseCategoryCriteriaMigrate();

        //Migrate Course Batches
        $this->batchMigrations();

        //Migrate Courses
        $this->courseMigrations();

        //Books Migrations
        $this->booksMigrations();

        //Bootcamps Migrations
        $this->bootcampMigrations();

        //Bootcamp Books Migrations
        $this->bootcampBooksMigrations();

        //Course Book Migrations
        $this->courseBookMigrations();

        //        // Course Criteria Migrate
        //        $this->courseCriteriaMigrate();

        // Course Faq Migrate
        $this->courseFaqMigrate();

        $top = new TopicMigration();
        $top->migrate();

        //Topics Doc Details Migrations
        $this->topicsDocDetailsMigrations();

        $this->displayMemoryUses('After Topic Doc Details');

        // Migrate Students
        $this->knowAboutLawsikhoQuestionMigrations();

        // Migrate Students
        $this->enrollmentQuestionsMigrations();

        // Enrollment Csv Log Migration
        $this->enrollmentCsvLogMigration();

        //Migrate Packages
        $this->packageMigrations();

        //Migrate Packages
        $this->packageCourseMappingMigrations();

        // Migrate Assignment Library
        $this->assignmentLibraryMigrations();

        // Migrate Students
        $this->studentMigrations();

        // Internal Notes History Migrations
        $this->internalNotesHistoryMigrations();

        // Student Internal Notes Migrations
        $this->studentInternalNotesMigrations();

        // Migrate Students
        $this->enrollmentFormMigrations();

        // Migrate Projects
        $this->projectsMigrations();

        // Migrate Projects Categories
        $this->projectCategoriesMigrations();

        // Migrate Projects Categories
        $this->projectTaskStudentFilesMigrations();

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

        // Migrate Notifications Comments
        $this->notificationCommentsMigrations();

        // Migrate Notifications Channels
        $this->notificationChannelsMappingMigrations();

        // Notification Batch Migration
        $this->notificationBatchMigration();

        // Notification Package Migration
        $this->notificationPackageMigration();

        // Notification Package Migration
        $this->notificationCourseMigration();

        // Migrate Classes
        $this->classesMigrations();

        // Migrate Classes Hosts
        $this->classHostsMigrations();

        // Class Experts Migrations
        $this->classExpertsMigrations();

        // Class Occurrence Date Migrations
        $this->classOccurrenceDateMigrations();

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

        // Class Packages Migrations
        $this->classPackagesMigrations();

        $this->displayMemoryUses('After Topic Migration');
        $this->cleanUpMemory();
        $this->displayMemoryUses('After Topic Cleanup');

        return 0;
    }

    public function displayMemoryUses($title)
    {
        $size = memory_get_usage(true);
        $unit = ['b', 'kb', 'mb', 'gb', 'tb', 'pb'];
        $result =
            @round($size / pow(1024, $i = floor(log($size, 1024))), 2) .
            ' ' .
            $unit[$i];
        $this->info('Memory Uses: ' . $title . ' : ' . $result);
    }

    private function migrateUserRole(): void
    {
        $this->alert('User Category/Role Started ');
        $roles = DB::connection('staging')
            ->table('tbl_user_category')
            ->orderBy('id')
            ->cursor();
        foreach ($roles as $role) {
            try {
                Role::query()->create([
                    'id' => $role->id,
                    'name' => $role->name,
                    'guard_name' => 'sanctum',
                    'status' => 1,
                    'created_at' => now(),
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

    private function permissionsMigration(): void
    {
        $this->alert('Permissions Migration started ');
        app(DatabaseSeeder::class)->call(
            PermissionSeederForLiveDataMigration::class
        );
        $this->alert('Permissions Migration ended ');
    }

    private function assignmentCSATFormReasonMigration(): void
    {
        $this->alert('Assignment CSAT Form Reason Migration started ');
        app(DatabaseSeeder::class)->call(
            AssignmentCSATFormReasonsSeeder::class
        );
        $this->alert('Assignment CSAT Form Reason Migration ended ');
    }

    private function evaluatorCsatFormReasonMigration(): void
    {
        $this->alert('Evaluator Csat Form Reason Migration started ');
        app(DatabaseSeeder::class)->call(EvaluatorCSATFormReasonSeeder::class);
        $this->alert('Evaluator Csat Form Reason Migration ended ');
    }

    private function npsFormReasonMigration(): void
    {
        $this->alert('Nps Form Reason Migration started ');

        $reasons = DB::connection('staging')
            ->table('tbl_nps_form_reason')
            ->orderBy('id')
            ->cursor();

        foreach ($reasons as $reason) {
            try {
                NPSFormReason::query()->insert([
                    'id' => $reason->id,
                    'question' => $reason->question,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Nps Form Reason Migration ended ');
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
        $users = DB::connection('staging')
            ->table('tbl_users')
            //            ->where('status', '!=', 'D')
            ->cursor();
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
            'edmingle_id' => $user->lms_id,
            'email' => $user->email,
            'calendly_link' =>
                $user->calendly_link == '' ? null : $user->calendly_link,
            'country_id' => 91,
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

    private function coursePlanTypeMigration(): void
    {
        $this->alert('Course Plan Type migration started ');
        app(DatabaseSeeder::class)->call(CoursePlanTypeSeeder::class);
        $this->alert('Course Plan Type migration ended ');
    }

    private function courseCategoryMigrate(): void
    {
        $this->alert('Course Category Started ');

        $courseCategories = DB::connection('staging')
            ->table('tbl_course_category')
            ->orderBy('id')
            ->cursor();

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

    private function tagMigration(): void
    {
        $this->alert('Tags master migration Started ');

        $tags = DB::connection('staging')
            ->table('tbl_assignment_tag')
            ->orderBy('id')
            ->cursor();

        foreach ($tags as $tag) {
            try {
                Tag::query()->create([
                    'id' => $tag->id,
                    'type' => Tag::ASSIGNMENT_TAG,
                    'name' => $tag->tagName,
                    'status' => Tag::ACTIVE,
                    'created_by' => 1
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Tags master migration ended ');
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
            'status' => $this->checkCourseCategoryStatus($category->status),
            'created_by' => 1
        ]);
    }

    /**
     * @param $status
     * @return int
     */
    private function checkCourseCategoryStatus($status): int
    {
        if ($status === 'D') {
            return CourseCategory::DEACTIVE;
        }

        return CourseCategory::ACTIVE;
    }

    private function courseCategoryCriteriaMigrate(): void
    {
        $this->alert('Course Category Criteria Migrate Started ');

        $categoryCriteria = DB::connection('staging')
            ->table('tbl_course_category_passing_criteria')
            ->orderBy('id')
            ->cursor();

        foreach ($categoryCriteria as $criteria) {
            try {
                if ($criteria->totalMarks === 0) {
                    continue;
                }
                CourseCategoryCriteria::query()->create([
                    'id' => $criteria->id,
                    'category_id' => $criteria->categoryId,
                    'minimum_exercises' => $criteria->totalExercise,
                    'each_exercises_marks' => $criteria->perSubMarks,
                    'min_attempt_exercises_percent' =>
                        $criteria->minSubjectiveAssignmentPercent,
                    'no_writing_assignments' =>
                        $criteria->totalWrittenAssignment,
                    'writing_assignments_marks' => $criteria->writtenTotalMarks,
                    'lms_mcq' => $criteria->lms_mcq,
                    'pass_marks_needed_percent' =>
                        $criteria->minTotalPassPercent,
                    'pass_marks_needed' =>
                        ($criteria->minTotalPassPercent *
                            $criteria->totalMarks) /
                        100,
                    'total_marks' => $criteria->totalMarks,
                    'created_at' => $criteria->added_date,
                    'updated_at' => $criteria->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course Category Criteria Migrate ended ');
    }

    private function batchMigrations(): void
    {
        $this->alert('Batch migration Started ');

        $batches = DB::connection('staging')
            ->table('tbl_batch')
            ->orderBy('id')
            ->cursor();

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
        $startDate = null;
        $endDate = null;
        if (Str::length($batch->batch_name) < 17) {
            $startDate = Carbon::make($batch->batch_name)?->format('Y-m-d');
            $endDate = Carbon::make($batch->batch_name)
                ?->addMonth()
                ?->format('Y-m-d');
        }
        CourseBatch::query()->create([
            'id' => $batch->id,
            'batch_date' => $batch->batch_name,
            'start_date' => $startDate,
            'date_of_compilation' => $endDate,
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

        $courses = DB::connection('staging')
            ->table('tbl_course')
            ->orderBy('id')
            ->cursor();

        foreach ($courses as $course) {
            try {
                $this->createCourse($course);
                if (!is_null($course->user_id)) {
                    $user_ids = explode(',', $course->user_id);
                    foreach ($user_ids as $id) {
                        $user = User::query()->find($id);
                        if ($user) {
                            try {
                                CourseEvaluatorMapping::query()->create([
                                    'course_id' => $course->id,
                                    'evaluator_id' => $user->id
                                ]);
                            } catch (QueryException $e) {
                                $this->error($e->getMessage());
                                Log::channel('live-data-migration')->info(
                                    $e->getMessage()
                                );
                                $this->newLine(1);
                            }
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
     * @param $course
     * @return void
     */
    private function createCourse($course): void
    {
        if ($course->course_category_id === 0) {
            $course->course_category_id = 1;
        }
        Course::query()->insert([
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
                $course->student_couch === 0 ? null : $course->student_couch,
            'student_writing_coach_id' =>
                $course->writing_coach === 0 ? null : $course->writing_coach,
            'freelance_id' => $this->checkCourseFreelancer($course->freelanc),
            'placement_id' => $this->checkCoursePlacement($course->placement),
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $course->added_date,
            'updated_at' => $course->modified_date
        ]);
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

    private function booksMigrations(): void
    {
        $this->alert('Books Migrations Started ');

        $books = DB::connection('staging')
            ->table('tbl_book_master_v2')
            ->orderBy('id')
            ->cursor();

        foreach ($books as $book) {
            try {
                Book::query()->insert([
                    'id' => $book->id,
                    'name' => $book->book_name,
                    'sku' => $book->sku,
                    'is_send_able' =>
                        $book->is_sent == 'Y'
                            ? Book::SEND_ABLE
                            : Book::NOT_SEND_ABLE,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Books Migrations ended ');
    }

    private function bootcampMigrations(): void
    {
        $this->alert('Bootcamps Migration Started ');

        $bootcamps = DB::connection('staging')
            ->table('tbl_bootcamp_master_v2')
            ->orderBy('id')
            ->cursor();

        foreach ($bootcamps as $bootcamp) {
            try {
                Bootcamp::query()->insert([
                    'id' => $bootcamp->id,
                    'name' => $bootcamp->bootcamp_name,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Bootcamps Migration ended ');
    }

    private function bootcampBooksMigrations(): void
    {
        $this->alert('Bootcamp Books Migrations Started ');

        $books = DB::connection('staging')
            ->table('tbl_book_bootcamp_mapping_v2')
            ->orderBy('id')
            ->cursor();

        foreach ($books as $book) {
            try {
                BootcampBook::query()->insert([
                    'bootcamp_id' => $book->bootcamp_id,
                    'book_id' => $book->book_id,
                    'delivery_start_date' => $book->delivery_date_start,
                    'created_at' => $book->created_at,
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Bootcamp Books Migrations ended ');
    }

    private function courseBookMigrations(): void
    {
        $this->alert('Course Book Migrations Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_book_course_mapping_v2')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                CourseBook::query()->insert([
                    'course_id' => $mapping->course_id,
                    'book_id' => $mapping->book_id,
                    'delivery_start_date' => $mapping->delivery_date_start,
                    'created_at' => $mapping->created_at,
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course Book Migrations ended ');
    }

    private function courseFaqMigrate(): void
    {
        $this->alert('Course Faq migration Started ');

        $courseFaq = DB::connection('staging')
            ->table('tbl_faq')
            ->orderBy('id')
            ->cursor();

        foreach ($courseFaq as $faq) {
            try {
                CourseFaq::query()->create([
                    'id' => $faq->id,
                    'course_id' => $faq->course_id,
                    'question' => $faq->questions,
                    'answer' => $faq->answer,
                    'status' => $this->checkCourseFaqStatus($faq->status),
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $faq->added_date,
                    'updated_at' => $faq->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course Faq migration ended ');
    }

    /**
     * @param $status
     * @return int
     */
    private function checkCourseFaqStatus($status): int
    {
        if ($status === 'A') {
            return CourseFaq::STATUS_ACTIVE;
        }
        if ($status === 'D') {
            return CourseFaq::STATUS_DEACTIVE;
        }

        return CourseFaq::STATUS_PENDING;
    }

    private function topicsDocDetailsMigrations(): void
    {
        $this->alert('Topics Doc Details Migrations Started ');

        $topics = DB::connection('staging')
            ->table('tbl_vidio_note_link_normalassignment')
            ->orderBy('id')
            ->cursor();

        foreach ($topics as $topic) {
            try {
                TopicDocDetail::query()->insert([
                    'id' => $topic->id,
                    'topic_id' => $topic->assignment_topic,
                    'title' => $topic->video_title,
                    'link' => $topic->video_link,
                    'note' => $topic->note_link,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $topic->added_date,
                    'updated_at' => $topic->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $topics = null;
        $this->alert('Topics Doc Details Migrations ended ');
    }

    private function knowAboutLawsikhoQuestionMigrations(): void
    {
        $this->alert('Know About Lawsikho Question Migrations Started ');

        $questions = DB::connection('staging')
            ->table('tbl_enroll_know_about_lawsikho')
            ->orderBy('know_id')
            ->cursor();

        foreach ($questions as $question) {
            try {
                KnowAboutLawsikhoQuestion::query()->insert([
                    'id' => $question->know_id,
                    'question' => $question->know_name,
                    'status' => $question->status,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Know About Lawsikho Question Migrations ended ');
    }

    private function enrollmentQuestionsMigrations(): void
    {
        $this->alert('Enrollment Questions Migrations Started ');

        $questions = DB::connection('staging')
            ->table('tbl_enroll_form_questions')
            ->orderBy('id')
            ->cursor();

        foreach ($questions as $question) {
            try {
                EnrollmentQuestion::query()->insert([
                    'id' => $question->id,
                    'question' => $question->question,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Enrollment Questions Migrations ended ');
    }

    private function enrollmentCsvLogMigration(): void
    {
        $this->alert('Enrollment Csv Log Migrations Started ');

        $logs = DB::connection('staging')
            ->table('tbl_enroll_csv_log')
            ->orderBy('id')
            ->cursor();

        foreach ($logs as $log) {
            try {
                EnrollmentCSVReport::query()->insert([
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'file_name' => $log->path,
                    'IP' => $log->ip,
                    'browser' => $log->browser,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Enrollment Csv Log Migrations ended ');
    }

    private function packageMigrations(): void
    {
        $this->alert('Package migration Started ');

        $packages = DB::connection('staging')
            ->table('tbl_package_master')
            ->orderBy('id')
            ->cursor();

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

        $packageCourseMappings = DB::connection('staging')
            ->table('tbl_pkg_course_mapping')
            ->orderBy('id')
            ->cursor();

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

        $assignments = DB::connection('staging')
            ->table('tbl_course_assignment_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($assignments as $assignment) {
            try {
                $this->createAssignment($assignment);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Assignment Library migration ended ');
    }

    /**
     * @param $assignment
     * @return void
     */
    private function createAssignment($assignment): void
    {
        Assignment::query()->insert([
            'id' => $assignment->id,
            'course_id' => $assignment->course_id,
            'topic_id' => $assignment->assignment_topic,
            'assignment_code' => $assignment->assignment_code,
            'assignment_download_file' => $assignment->assignment_download_file,
            'assignment_type' => ($assignment->assignment_type = 2
                ? Assignment::TYPE_SUBJECTIVE
                : Assignment::TYPE_WRITTEN),
            'number_of_exercises' => 2,
            'plagiarism' => $assignment->plagreq,
            'word_count' => $assignment->wordcount,
            'ref_assignment_no' => $assignment->assignment_no,
            'status' => $this->checkAssignmentStatus($assignment->status),
            'package_id' => null,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $assignment->added_date,
            'updated_at' => $assignment->modified_date
        ]);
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
     * @return int
     */
    private function createStudent($student): int
    {
        return Student::query()->insertGetId([
            'id' => $student->id,
            'reg_code' => $student->reg_code,
            'full_name' => $student->fullname,
            'email' => $student->student_email,
            'address' => $student->student_address,
            'phone' => $student->student_mobile ?? 918121020023,
            'kanboard_id' => $student->kanboard_id,
            'password' => bcrypt($student->tmp_student_password),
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
            'updated_at' => $student->modified_date,
            'lms_id' => $student->lms_id ?? null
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

    private function internalNotesHistoryMigrations(): void
    {
        $this->alert('Internal Notes History migration Started ');

        $notes = DB::connection('staging')
            ->table('tbl_internal_note_history')
            ->orderBy('id')
            ->cursor();

        foreach ($notes as $note) {
            try {
                InternalNotesHistory::query()->insert([
                    'id' => $note->id,
                    'student_id' => $note->student_id,
                    'internal_note_id' => $note->internal_note_id,
                    'notes' => $note->notes,
                    'status' => $this->checkInternalNotesHistoryStatus(
                        $note->status
                    ),
                    'created_by' => $note->added_by,
                    'created_at' => $note->added_date,
                    'updated_at' => $note->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Internal Notes History migration ended ');
    }

    /**
     * @param $status
     * @return int
     */
    private function checkInternalNotesHistoryStatus($status): int
    {
        if ($status === 'A') {
            return InternalNotesHistory::STATUS_ACTIVE;
        }
        if ($status === 'D') {
            return InternalNotesHistory::STATUS_DEACTIVE;
        }

        return InternalNotesHistory::STATUS_PENDING;
    }

    private function studentInternalNotesMigrations(): void
    {
        $this->alert('Student Internal Notes Migrations Started ');

        $notes = DB::connection('staging')
            ->table('tbl_student_internal_notes')
            ->orderBy('id')
            ->cursor();

        foreach ($notes as $note) {
            try {
                StudentInternalNotes::query()->insert([
                    'id' => $note->id,
                    'student_id' => $note->id_student,
                    'history_tab_id' => $note->history_tab_id,
                    'notes' => $note->notes,
                    'status' => ($note->status = 'Y'
                        ? StudentInternalNotes::Edited
                        : StudentInternalNotes::Not_Edited),
                    'created_by' => $note->added_by,
                    'created_at' => $note->added_date,
                    'updated_at' => $note->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Student Internal Notes Migrations ended ');
    }

    private function enrollmentFormMigrations(): void
    {
        $this->alert('Enrollment Form Started ');

        $answers = DB::connection('staging')
            ->table('tbl_enrollment_form')
            ->where('is_old_rec', '=', 'N')
            ->orderBy('enrollmentform_id')
            ->cursor();

        $questions = EnrollmentQuestion::query()->get(['id', 'question']);

        $questions = collect($questions);

        foreach ($answers as $answer) {
            try {
                if ($answer->student_id === 0) {
                    continue;
                }

                Student::query()
                    ->where('id', $answer->student_id)
                    ->orWhere('email', '=', $answer->email_id)
                    ->update([
                        'gender' => $answer->gender === 0 ? 'male' : 'female',
                        'date_of_birth' => $answer->birthday,
                        'father_name' => $answer->father,
                        'address' => $answer->address,
                        'pin_code' => $answer->zipcode,
                        'city' => $answer->city,
                        'state' => $answer->state,
                        'country' => $answer->country,
                        'linked_in_link' => $answer->linkedin_profile,
                        'enrollment_form_filled_at' => $answer->added_date,
                        'cv_title' => $answer->cv_title,
                        'id_image' => $answer->id_image,
                        'image' => $answer->image
                    ]);

                $questionsAnswers = DB::connection('staging')
                    ->table('tbl_enroll_form_entry_answers')
                    ->where('enroll_entry_id', $answer->enrollmentform_id)
                    ->get();

                if (!is_null($answer->know_abt_lawsikho)) {
                    try {
                        foreach (
                            json_decode($answer->know_abt_lawsikho)
                            as $id
                        ) {
                            try {
                                KnowAboutLawsikhoStudentAnswer::query()->insert(
                                    [
                                        'student_id' => $answer->student_id,
                                        'answer_id' => $id,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ]
                                );
                            } catch (QueryException $e) {
                                $this->error($e->getMessage());
                                Log::channel('live-data-migration')->info(
                                    $e->getMessage()
                                );
                                $this->newLine(1);
                            }
                        }
                    } catch (JsonException $e) {
                        $this->error($e->getMessage());
                    }
                }

                foreach ($questionsAnswers as $data) {
                    $questionId = $questions->firstWhere(
                        'id',
                        '=',
                        $data->question_id
                    );

                    if (is_null($questionId)) {
                        continue;
                    }

                    if (Str::substr($data->users_response, 0, 1) === '[') {
                        EnrollmentQuestionAnswer::query()->insert([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => $data->users_response,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    } elseif (Str::contains($data->users_response, '[')) {
                        EnrollmentQuestionAnswer::query()->create([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => [
                                Str::remove(
                                    ']',
                                    Str::remove('[', $data->users_response)
                                )
                            ]
                        ]);
                    } else {
                        EnrollmentQuestionAnswer::query()->create([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => [$data->users_response]
                        ]);
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Enrollment Form ended ');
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
                Project::query()->insert([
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
                            ProjectMentor::query()->insert([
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
                ProjectCategory::query()->insert([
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

    private function projectTaskStudentFilesMigrations(): void
    {
        $this->alert('Project Task Student Files migration Started ');

        $files = DB::connection('staging')
            ->table('tbl_student_task_file_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($files as $file) {
            try {
                ProjectTaskStudentFiles::query()->create([
                    'id' => $file->id,
                    'student_id' => $file->stu_id,
                    'file_name' => $file->file_name,
                    'created_at' => $file->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Project Task Student Files migration ended ');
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
                NotificationCategory::query()->insert([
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
                NotificationChannel::query()->insert([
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
                NotificationTags::query()->insert([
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
        Notification::query()->insert([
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
                NotificationTag::query()->insert([
                    'id' => $tag->id,
                    'notification_id' => $tag->notification_id,
                    'tag_id' => $tag->tag_id,
                    'created_at' => $tag->created_at,
                    'updated_at' => $tag->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notifications Tags Mapping migration ended ');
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
                NotificationComment::query()->insert([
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

    private function notificationChannelsMappingMigrations(): void
    {
        $this->alert('Notification Channels Mapping Migrations Started ');

        $channels = DB::connection('staging')
            ->table('tbl_notification_channel_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($channels as $channel) {
            try {
                ChannelNotification::query()->insert([
                    'id' => $channel->id,
                    'notification_id' => $channel->notification_id,
                    'channel_id' => $channel->channel_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notification Channels Mapping Migrations ended ');
    }

    private function notificationBatchMigration(): void
    {
        $this->alert('Notification Batch migration Started ');

        $batches = DB::connection('staging')
            ->table('tbl_notification_batch_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($batches as $batch) {
            try {
                if ($batch->batch_id !== 0) {
                    BatchNotification::query()->insert([
                        'id' => $batch->id,
                        'notification_id' => $batch->notification_id,
                        'batch_id' => $batch->batch_id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notification Batch migration ended ');
    }

    private function notificationPackageMigration(): void
    {
        $this->alert('Notification Package migration Started ');

        $batches = DB::connection('staging')
            ->table('tbl_notification_package_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($batches as $batch) {
            try {
                PackageNotification::query()->insert([
                    'id' => $batch->id,
                    'notification_id' => $batch->notification_id,
                    'package_id' => $batch->pkg_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notification Package migration ended ');
    }

    private function notificationCourseMigration(): void
    {
        $this->alert('Notification Course migration Started ');

        $courses = DB::connection('staging')
            ->table('tbl_notification_course_mapping')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($courses as $course) {
            try {
                if ($course->course_id) {
                    CourseNotification::query()->insert([
                        'id' => $course->id,
                        'notification_id' => $course->notification_id,
                        'course_id' => $course->course_id,
                        'created_at' => $course->added_date,
                        'updated_at' => $course->added_date
                    ]);
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Notification Course migration ended ');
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
                Classes::query()->insert([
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

    private function checkClassesStatus($status)
    {
        if ($status === 'A') {
            return Classes::ONN;
        }

        return Classes::OF;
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
                ClassHost::query()->insert([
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
                ClassExpert::query()->insert([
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
            $userFormNewDataBase = User::query()->find($class->created_by);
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

    private function classOccurrenceDateMigrations(): void
    {
        $this->alert('Class Occurrence Date migration Started ');

        $occurrences = DB::connection('staging')
            ->table('tbl_class_date_relation')
            ->orderBy('id')
            ->cursor();

        foreach ($occurrences as $occurrence) {
            try {
                $this->createClassOccurrenceDate($occurrence);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Class Occurrence Date migration ended ');
    }

    /**
     * @param $occurrence
     * @return void
     */
    private function createClassOccurrenceDate($occurrence): void
    {
        ClassOccurranceDate::query()->insert([
            'id' => $occurrence->id,
            'class_id' => $occurrence->class_id,
            'occurrence_id' => $occurrence->occurrence_id,
            'class_start' => $occurrence->class_start,
            'class_end' => $occurrence->class_end,
            'uuid' => $occurrence->uuid,
            'csat_link' => $occurrence->csat_link,
            'zoom_sync' => $occurrence->zoom_sync,
            'manual_sync' => $occurrence->manual_sync,
            'created_at' => $occurrence->createdOn,
            'updated_at' => $occurrence->createdOn
        ]);
    }

    private function classCSATFormMigrations(): void
    {
        $this->alert('Classes CSAT Form migration Started ');

        $forms = DB::connection('staging')
            ->table('tbl_class_csat_form')
            ->orderBy('id')
            ->get();

        foreach ($forms as $form) {
            try {
                ClassCSATForm::query()->insert([
                    'id' => $form->id,
                    'student_id' => $form->student_id,
                    'class_date_relation_id' => $form->class_date_relation_id,
                    'rating' => $form->rating,
                    'other_opinion' => $form->other_option,
                    'comment' => $form->comment,
                    'status' => $form->status,
                    'created_at' => $form->created_at,
                    'updated_at' => $form->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes CSAT Form migration ended ');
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
                ClassCSATFormReason::query()->insert([
                    'id' => $reason->id,
                    'question' => $reason->question,
                    'parent_id' => $reason->parent_id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes CSAT Form Reasons migration ended ');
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
                ClassCSATFormReasonMaping::query()->insert([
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

    private function classCourseMappingMigrations(): void
    {
        $this->alert('Classes Course migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_course_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                ClassCourseMapping::query()->insert([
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
                ClassCourseBatch::query()->insert([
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

    private function classTopicAndTypeMappingMigrations(): void
    {
        $this->alert('Classes Topic and Type mapping migration Started ');

        $mappings = DB::connection('staging')
            ->table('tbl_class_type_topic_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($mappings as $mapping) {
            try {
                ClassTopicAndType::query()->insert([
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

    private function classPackagesMigrations(): void
    {
        $this->alert('Classes Package migration Started ');

        $packages = DB::connection('staging')
            ->table('tbl_class_pkg_mapping')
            ->orderBy('id')
            ->cursor();

        foreach ($packages as $package) {
            try {
                ClassPackage::query()->create([
                    'id' => $package->id,
                    'class_id' => $package->class_id,
                    'package_id' => $package->pkg_id,
                    'created_at' => $package->added_date,
                    'updated_at' => $package->added_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Classes Package migration ended ');
    }

    public function cleanUpMemory()
    {
        gc_collect_cycles();
    }

    private function courseCriteriaMigrate(): void
    {
        $this->alert('Course Criteria migration Started ');

        $courseCriteria = DB::connection('staging')
            ->table('tbl_course_passing_criteria')
            ->orderBy('id')
            ->cursor();

        foreach ($courseCriteria as $criteria) {
            try {
                CourseCriteria::query()->insert([
                    'id' => $criteria->id,
                    'course_id' => $criteria->course_id,
                    'minimum_exercises' => $criteria->totalExercise,
                    'each_exercises_marks' => $criteria->perSubMarks,
                    'min_attempt_exercises_percent' =>
                        $criteria->minSubjectiveAssignmentPercent,
                    'no_writing_assignments' => $criteria->no_of_writting_ex,
                    'writing_assignments_marks' => $criteria->writtenTotalMarks,
                    'lms_mcq' => $criteria->lms_mcq,
                    'pass_marks_needed_percent' =>
                        $criteria->minTotalPassPercent,
                    'pass_marks_needed' => $criteria->passing_marks,
                    'total_marks' => $criteria->total_marks,
                    'created_at' => $criteria->added_date,
                    'updated_at' => $criteria->modified_date
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Course Criteria migration ended ');
    }

    private function topicsMigrations(): void
    {
        $this->alert('Topics migration Started ');

        //$topics = DB::connection('staging')->table('tbl_topic_master')->orderBy('id');

        foreach (
            DB::connection('staging')
                ->table('tbl_topic_master')
                ->orderBy('id')
                ->cursor()
            as $topic
        ) {
            try {
                $this->createTopic($topic);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
            $this->displayMemoryUses('Topic Master');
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

    /**
     * @param $status
     * @return int
     */
    private function checkStudentInternalNotesStatus($status): int
    {
        if ($status === 'A') {
            return StudentInternalNotes::Active;
        }
        if ($status === 'D') {
            return StudentInternalNotes::Deactive;
        }

        return StudentInternalNotes::Pending;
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
                $newEnrollment = $this->getNewEnrollment($enrollment);

                $studentAssignments = DB::connection('staging')
                    ->table('tbl_student_course_batch_assignement')
                    ->where('student_course_batch_id', '=', $enrollment->id)
                    ->cursor();

                if ($studentAssignments) {
                    foreach ($studentAssignments as $studentAssignment) {
                        $assignmentLibrary = Assignment::query()->insertGetId([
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
                            'assignment_id' => $assignmentLibrary,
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

                        $results = DB::connection('staging')
                            ->table('tbl_results')
                            ->where('assign_id', '=', $studentAssignment->id)
                            ->cursor();

                        if ($results) {
                            foreach ($results as $result) {
                                $this->createResult($result, $newEnrollment);

                                $resultScores = DB::connection('staging')
                                    ->table('tbl_result_exercise_scores')
                                    ->where('result_id', '=', $result->id)
                                    ->cursor();

                                if ($resultScores) {
                                    foreach ($resultScores as $score) {
                                        try {
                                            ResultExerciseScore::query()->insert(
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
                                        } catch (QueryException $e) {
                                            $this->error($e->getMessage());
                                            Log::channel(
                                                'live-data-migration'
                                            )->info($e->getMessage());
                                            $this->newLine(1);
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
     * @param mixed $result
     * @param Model|Builder $newPackageEnrollment
     * @return void
     */
    private function createResult(
        mixed $result,
        Model|Builder $newPackageEnrollment
    ): void {
        Result::query()->insert([
            'id' => $result->id,
            'assignment_id' => $result->assign_id,
            'student_id' => $newPackageEnrollment->student->id,
            'evaluator_id' => $result->evaluator_id,
            'status' => $this->checkResultStatus($result->status),
            'plagiarism_result' => $result->pagreq_in_per,
            'plagiarism_result_file' => $result->prag_ref_file,
            'submitted_date' => $result->submitted_date,
            'evaluation_due_date' => Carbon::make(
                $result->submitted_date
            )?->addDays(7),
            'submitted_file' => $result->submitted_file,
            'waive_marks' => $result->waive_marks,

            'feedback_file' => $result->feedback_file_name,
            'feedback_file_original_name' => $result->org_feedback_file_name,
            'feedback_link' => $result->org_student_file,
            'evaluation_date' => $result->mail_notification,
            'is_email_sent' => $this->checkResultEmailStatus(
                $result->is_email_sent
            ),
            'feedback_to_student' => $result->feedback_to_student,
            'is_review_done' => $result->is_review_done,
            'bootcamp_id' => $result->bootcamp_id,
            'unicheck_details' => $result->unicheck_details,
            'unicheck_file_details' => $result->unicheck_file_details,
            'unicheck_check_details' => $result->unicheck_check_details,
            'created_at' => $result->added_date,
            'updated_at' => $result->modified_date
        ]);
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
                                $newPackageEnrollment->id,
                                $enrollment->pkg_id
                            )
                        ]);

                        $libraryAssignments = DB::connection('staging')->select(
                            "select * from tbl_course_assignment_mapping where course_id = {$course->course_id}"
                        );

                        if ($libraryAssignments) {
                            foreach ($libraryAssignments as $data) {
                                $this->createStudentAssignment(
                                    $newPackageEnrollment,
                                    $data
                                );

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
                                        $this->createResult(
                                            $result,
                                            $newPackageEnrollment
                                        );

                                        $resultScores = DB::connection(
                                            'staging'
                                        )
                                            ->table(
                                                'tbl_result_exercise_scores'
                                            )
                                            ->where('result_id', $result->id)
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

    /**
     * @param Model|Builder $newPackageEnrollment
     * @param mixed $data
     * @return void
     */
    private function createStudentAssignment(
        Model|Builder $newPackageEnrollment,
        mixed $data
    ): void {
        $dbAssignment = DB::connection('staging')
            ->table('tbl_course_assignment_mapping')
            ->where('id', '=', $data->id)
            ->first();

        if ($dbAssignment) {
            $topicFormNewDataBase = Assignment::query()->find($data->id);

            if (!$topicFormNewDataBase) {
                $this->createAssignment($dbAssignment);
            }
        }

        StudentAssignment::query()->create([
            'enrollment_id' => $newPackageEnrollment->id,
            'assignment_id' => $data->id,
            'submit_counter' => 1,
            'status' => StudentAssignment::STATUS_ACTIVE,
            'number_of_exercises' => 2,
            'mandatory' => $this->checkEnrollmentRequestForCertificateStatus(
                $data->mandatory
            ),
            'created_by' => 1,
            'updated_by' => 1
        ]);
    }

    /**
     * @param $form
     * @return void
     */
    private function createClassCSATForm($form): void
    {
        $dbClassOccurrenceDate = DB::connection('staging')
            ->table('tbl_class_date_relation')
            ->where('id', '=', $form->class_date_relation_id)
            ->first();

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
            'updated_at' => $form->created_at
        ]);
    }

    /**
     * @param $mapping
     * @return void
     */
    private function createClassCourseMapping($mapping): void
    {
        $dbClass = DB::connection('staging')
            ->table('tbl_classes')
            ->where('id', '=', $mapping->class_id)
            ->first();

        if ($dbClass) {
            $classFromNewDataBase = Classes::query()->find($mapping->class_id);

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
}
