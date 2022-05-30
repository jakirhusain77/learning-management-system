<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\Package\Entities\Package;
use Modules\Role\Entities\Role;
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
                Role::create([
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

    private function migrateUser(): void
    {
        // User table Migration
        echo "User Table Migration Started \n";
        $users = DB::connection('staging')->select(
            'select * from tbl_users ORDER BY id ASC'
        );
        foreach ($users as $user) {
            try {
                $userExplodedNames = explode(' ', $user->full_name);
                $createdUser = User::create([
                    'id' => $user->id,
                    'title' => '',
                    'first_name' =>
                        count($userExplodedNames) > 1
                            ? $userExplodedNames[0]
                            : $user->full_name,
                    'last_name' =>
                        count($userExplodedNames) > 1
                            ? str_replace(
                                $userExplodedNames[0],
                                '',
                                $user->full_name
                            )
                            : '',
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'calendly_link' =>
                        $user->calendly_link == ''
                            ? null
                            : $user->calendly_link,
                    'country_id' => '91',
                    'phone' => $user->phone,
                    'status' => $this->checkUserStatus($user->status),
                    'kanboard_id' => $user->kanboard_id,
                    'forum_text' => $user->forum_token,
                    'forum_token_time' =>
                        $user->forum_token_insert == '0000-00-00'
                            ? null
                            : $user->forum_token_insert,
                    'password' => $user->password
                ]);
                $createdUser->assignRole($user->category_id);
            } catch (QueryException $e) {
                echo json_encode($e->errorInfo) . "\n";
            }
        }
        echo "User Table Migration End \n";
    }

    private function courseCategoryMigrate(): void
    {
        echo "Course Category Started \n";

        $courseCategories = DB::connection('staging')->select(
            'select * from tbl_course_category ORDER BY id ASC'
        );

        CourseCategory::create([
            'parent_id' => null,
            'category_name' => 'Bootcamp Written Assignment',
            'status' => 1,
            'created_by' => 1
        ]);
        foreach ($courseCategories as $category) {
            try {
                CourseCategory::create([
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

    private function topicsMigrations(): void
    {
        echo "Topics migration Started \n";

        $topics = DB::connection('staging')->select(
            'select * from tbl_topic_master ORDER BY id ASC LIMIT 50'
        );

        foreach ($topics as $topic) {
            try {
                Topic::create([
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
            'select * from tbl_package_master ORDER BY id ASC LIMIT 50'
        );

        foreach ($packages as $package) {
            try {
                Package::create([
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

    private function batchMigrations(): void
    {
        echo "Batch migration Started \n";

        $batches = DB::connection('staging')->select(
            'select * from tbl_batch ORDER BY id ASC'
        );

        foreach ($batches as $batch) {
            try {
                CourseBatch::create([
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

    private function countryMigration(): void
    {
        echo "Country migration started \n";
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        echo "Country migration ended \n";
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

    private function checkCoursePlacement($placement)
    {
        if ($placement === 0) {
            return null;
        }
        $user = User::query()->find($placement);
        return $user->id ?? null;
    }

    private function checkCourseFreelancer($freelancer)
    {
        if ($freelancer === 0) {
            return null;
        }
        $user = User::query()->find($freelancer);
        return $user->id ?? null;
    }
}
