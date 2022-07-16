<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;

class MigratePackageEnrollmentsFromThreeHundredToThreeFifty extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-package-enrollments-from-300-to-350';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
    public function handle()
    {
        DB::disableQueryLog();
        DB::connection('staging')->disableQueryLog();
        DB::connection('mysql')->disableQueryLog();
        // Migrate Package Enrollments
        $this->PackageEnrollmentsMigrations();

        return 0;
    }

    private function PackageEnrollmentsMigrations(): void
    {
        $this->alert('Package Enrollments migration Started ');
        foreach (
            DB::connection('staging')->select(
                "select * from tbl_student_course_batch where pkg_id is not null and course_type = 'M' LIMIT 50 OFFSET 300"
            )
            as $enrollment
        ) {
            $this->displayMemoryUses('Memory usage before start: ');
            try {
                foreach (
                    DB::connection('mysql')->select(
                        'select course_id from package_course_mappings where package_id = ?',
                        [$enrollment->pkg_id]
                    )
                    as $course
                ) {
                    $newPackageEnrollment = Enrollment::query()->insertGetId([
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
                        'course_expiry_date' => $enrollment->course_expiry_date,
                        'student_id' => $enrollment->student_id,
                        'package_id' => $enrollment->pkg_id,
                        'type' => Enrollment::PACKAGE_ENROLLMENT,
                        'is_certified' => $this->checkEnrollmentCertifiedStatus(
                            $enrollment->certified
                        ),
                        'course_plan_type_id' =>
                            $enrollment->course_plan_type_id,
                        'reference_package' => $enrollment->packageRef,
                        'passing_criteria' => $enrollment->passCriteria,
                        'mcq_score' => $enrollment->mcq_score,
                        'certified_by' => $enrollment->certified_by,
                        'certified_datetime' => $enrollment->certified_datetime,
                        'certificate_file' => $enrollment->certificatFile,
                        'is_passing_condition_added' =>
                            $enrollment->passCondAddedInCat === 'Y',
                        'current_percent' => $enrollment->current_percent,
                        'subjective_passing_percent' =>
                            $enrollment->subPassPercent,
                        'written_passing_percent' =>
                            $enrollment->wriPassPercent,
                        'completed_at' => $enrollment->complete_on,
                        'created_by' => 1,
                        'updated_by' => 1,
                        'created_at' => $enrollment->added_date,
                        'updated_at' => $enrollment->modified_date
                    ]);

                    Enrollment::find($newPackageEnrollment)->update([
                        'enrollment_code' => app(
                            EnrollmentController::class
                        )->generateEnrollmentCodeForPackage(
                            $newPackageEnrollment
                        )
                    ]);
                    foreach (
                        DB::connection('mysql')->select(
                            "select * from assignments where course_id = {$course->course_id} group by topic_id order by id"
                        )
                        as $data
                    ) {
                        DB::connection('mysql')
                            ->table('student_assignments')
                            ->insert([
                                'enrollment_id' => $newPackageEnrollment,
                                'assignment_id' => DB::connection('mysql')
                                    ->table('assignments')
                                    ->insertGetId([
                                        'course_id' => $data->course_id,
                                        'topic_id' => $data->topic_id,
                                        'assignment_code' =>
                                            $data->assignment_code,
                                        'assignment_download_file' =>
                                            $data->assignment_download_file,
                                        'assignment_type' =>
                                            $data->assignment_type,
                                        'number_of_exercises' =>
                                            $data->number_of_exercises,
                                        'plagiarism' => $data->plagiarism,
                                        'word_count' => $data->word_count,
                                        'ref_assignment_no' =>
                                            $data->ref_assignment_no,
                                        'status' => $data->status,
                                        'created_by' => 1,
                                        'updated_by' => 1,
                                        'created_at' => $data->created_by,
                                        'updated_at' => $data->updated_by
                                    ]),
                                'submit_counter' => 1,
                                'status' => 1,
                                'number_of_exercises' => 2,
                                'mandatory' => false,
                                'created_by' => 1,
                                'updated_by' => 1
                            ]);
                        $data = null;
                    }
                    $newPackageEnrollment = null;
                }
            } catch (QueryException $e) {
                Log::channel('live-data-migration')->info($e->getMessage());
            }
            $this->displayMemoryUses('Memory usage at end: ');
        }
        $this->alert('Package Enrollments migration ended ');
    }

    public function displayMemoryUses($title): void
    {
        $size = memory_get_usage(true);
        $unit = ['b', 'kb', 'mb', 'gb', 'tb', 'pb'];
        $result =
            @round($size / 1024 ** ($i = floor(log($size, 1024))), 2) .
            ' ' .
            $unit[$i];
        $this->info('Memory Uses: ' . $title . ' : ' . $result);
        unset($size, $unit, $result, $i, $title);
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
}
