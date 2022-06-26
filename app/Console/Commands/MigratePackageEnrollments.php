<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\StudentAssignment\Entities\StudentAssignment;

class MigratePackageEnrollments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-package-enrollments';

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
        // Migrate Package Enrollments
        $this->PackageEnrollmentsMigrations();

        return 0;
    }

    private function PackageEnrollmentsMigrations(): void
    {
        $this->alert('Package Enrollments migration Started ');

        $packageEnrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->where(function (Builder $builder) {
                $builder
                    ->whereNotNull('pkg_id')
                    ->where('course_type', '=', 'M');
            })
            ->cursor();

        foreach ($packageEnrollments as $enrollment) {
            $this->displayMemoryUses('Memory Package: ');
            try {
                $packageCourses = DB::connection('staging')
                    ->table('tbl_pkg_course_mapping')
                    ->where('pkg_id', '=', $enrollment->pkg_id)
                    ->get();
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
                            'completed' =>
                                $enrollment->complete === 'Y'
                                    ? Enrollment::COMPLETED
                                    : Enrollment::NOT_COMPLETED,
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

                        $libraryAssignments = DB::connection('staging')
                            ->table('tbl_course_assignment_mapping')
                            ->where('course_id', '=', $course->course_id)
                            ->get();

                        if ($libraryAssignments) {
                            foreach ($libraryAssignments as $data) {
                                $this->createStudentAssignment(
                                    $newPackageEnrollment,
                                    $data
                                );
                            }
                        }

                        unset($course);
                        unset($newPackageEnrollment);
                        unset($libraryAssignments);
                    }
                }
                unset($packageCourses);
            } catch (QueryException $e) {
                //$this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                // $this->newLine(1);
            }
            unset($enrollment);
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
     * @param Model|\Illuminate\Database\Eloquent\Builder $newPackageEnrollment
     * @param mixed $data
     * @return void
     */
    private function createStudentAssignment(
        Model|Builder $newPackageEnrollment,
        mixed $data
    ): void {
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
}
