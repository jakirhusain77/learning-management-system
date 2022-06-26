<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReasonMaping;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class MigrateLiveEnrollmentsData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-enrollments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will migrate enrollments form live database';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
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

    public function cleanUpMemory(): void
    {
        gc_collect_cycles();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // $this->localDBClean();

        DB::disableQueryLog();
        DB::connection('staging')->disableQueryLog();

        // Migrate Enrollments
        $this->enrollmentsMigrations();

        // Migrate Package Enrollments
        //$this->PackageEnrollmentsMigrations();

        // First Assignment Send Log Migrations
        // $this->firstAssignmentSendLogMigrations();

        return 0;
    }

    public function localDBClean(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        DB::table('enrollments')->truncate();
        // DB::table('assignments')->truncate();
        DB::table('results')->truncate();
        DB::table('result_exercise_scores')->truncate();
        DB::table('student_assignments')->truncate();
        DB::table('nps_form')->truncate();
        DB::table('nps_form_reason_maping')->truncate();
        DB::table('assignment_csat_form')->truncate();
        DB::table('assignment_csat_form_reasons_mapping')->truncate();
        DB::table('evaluator_csat_form')->truncate();
        DB::table('evaluator_csat_form_reason_maping')->truncate();


        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $this->info('Memory Uses After Trancate: ');
    }

    private function enrollmentsMigrations(): void
    {
        $this->alert('Enrollments migration Started ');

        $this->displayMemoryUses('Starting Migration');
        $lastEnrollmentId = 0;
        $lastEnrollment = Enrollment::query()
            ->orderBy('id', 'desc')
            ->first();
        if (!is_null($lastEnrollment)) {
            $lastEnrollmentId = $lastEnrollment->id;
        }

        foreach (
            DB::connection('staging')
                ->table('tbl_student_course_batch')
                ->whereNull('pkg_id')
                ->where('id', '>', $lastEnrollmentId)
                ->orderBy('id')
                ->take(1000)
                ->cursor()
            as $enrollment
        ) {
            try {
                $newEnrollment = $this->getNewEnrollment($enrollment);

                $npsData = DB::connection('staging')
                    ->table('tbl_nps_form')
                    ->where('enrollment_id', '=', $enrollment->id)
                    ->cursor();
                if ($npsData) {
                    foreach ($npsData as $nps) {
                        $newNpsId = NPSForm::query()->insertGetId([
                            'id' => $nps->id,
                            'student_id' => $nps->student_id,
                            'enrollment_id' => $nps->enrollment_id,
                            'course_id' => $nps->course_id,
                            'batch_id' => $nps->batch_id,
                            'survey_type' => $nps->survey_type,
                            'rating' => $nps->rating,
                            'reason' => $nps->reason,
                            'experience' => $nps->experience,
                            'suggestions' => $nps->suggestions,
                            'created_at' => $nps->created_at
                        ]);

                        $npsReasonMappings = DB::connection('staging')
                            ->table('tbl_nps_form_reason_maping')
                            ->where('nps_id', '=', $newNpsId)
                            ->cursor();
                        if ($npsReasonMappings) {
                            foreach ($npsReasonMappings as $mapping) {
                                NPSFormReasonMaping::query()->insert([
                                    'id' => $mapping->id,
                                    'nps_id' => $mapping->nps_id,
                                    'reason_id' => $mapping->reason_id
                                ]);
                            }
                        }
                    }
                }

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

                        StudentAssignment::query()->insert([
                            'id' => $studentAssignment->id,
                            'enrollment_id' => $enrollment->id,
                            'assignment_id' => $assignmentLibrary,
                            'submission_last_date' =>
                                $studentAssignment->submission_last_date,
                            'submit_counter' =>
                                $studentAssignment->resubmit_counter,
                            'status' => $this->checkStudentAssignmentStatus(
                                $studentAssignment->review_done,
                                $studentAssignment->is_assignment_submitted,
                                $studentAssignment->status
                            ),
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

                        $assignmentCSAT = DB::connection('staging')
                            ->table('tbl_csat_form')
                            ->where(
                                'assignment_id',
                                '=',
                                $studentAssignment->id
                            )
                            ->cursor();
                        if ($assignmentCSAT) {
                            foreach ($assignmentCSAT as $csat) {
                                $newCSATId = AssignmentCSATForm::query()->insertGetId(
                                    [
                                        'id' => $csat->id,
                                        'student_id' => $csat->student_id,
                                        'enrollment_id' => $csat->enrollment_id,
                                        'assignment_id' => $csat->assignment_id,
                                        'course_id' => $csat->course_id,
                                        'batch_id' => $csat->batch_id,
                                        'package_id' => $csat->package_id,
                                        'rating' => $csat->rating,
                                        'comment' => $csat->comment,
                                        'created_at' => $csat->created_at
                                    ]
                                );

                                $assignmentCSATReasonMappings = DB::connection(
                                    'staging'
                                )
                                    ->table('tbl_csat_form_reason_maping')
                                    ->where('csat_id', '=', $newCSATId)
                                    ->cursor();
                                if ($assignmentCSATReasonMappings) {
                                    foreach (
                                        $assignmentCSATReasonMappings
                                        as $mapping
                                    ) {
                                        AssignmentCSATFormReasonsMapping::query()->insert(
                                            [
                                                'id' => $mapping->id,
                                                'csat_id' => $mapping->csat_id,
                                                'reason_id' =>
                                                    $mapping->reason_id
                                            ]
                                        );
                                    }
                                }
                            }
                        }

                        $results = DB::connection('staging')
                            ->table('tbl_results')
                            ->where('assign_id', '=', $studentAssignment->id)
                            ->cursor();

                        if ($results) {
                            foreach ($results as $result) {
                                $this->createResult($result, $newEnrollment);

                                $evaluatorCSAT = DB::connection('staging')
                                    ->table('tbl_evaluator_csat_form')
                                    ->where('result_id', '=', $result->id)
                                    ->cursor();
                                if ($evaluatorCSAT) {
                                    foreach ($evaluatorCSAT as $csat) {
                                        $newCSATId = EvaluatorCSATForm::query()->insertGetId(
                                            [
                                                'id' => $csat->id,
                                                'student_id' =>
                                                    $csat->student_id,
                                                'result_id' => $csat->result_id,
                                                'evaluator_id' =>
                                                    $csat->evaluator_id,
                                                'rating' => $csat->rating,
                                                'other_option' =>
                                                    $csat->other_option,
                                                'comment' => $csat->comment,
                                                'status' => $csat->status,
                                                'created_at' =>
                                                    $csat->created_at
                                            ]
                                        );

                                        $evaluatorCSATReasonMappings = DB::connection(
                                            'staging'
                                        )
                                            ->table(
                                                'tbl_evaluator_csat_form_reason_maping'
                                            )
                                            ->where('csat_id', '=', $newCSATId)
                                            ->cursor();
                                        if ($evaluatorCSATReasonMappings) {
                                            foreach (
                                                $evaluatorCSATReasonMappings
                                                as $mapping
                                            ) {
                                                EvaluatorCSATFormReasonMaping::query()->insert(
                                                    [
                                                        'id' => $mapping->id,
                                                        'csat_id' =>
                                                            $mapping->csat_id,
                                                        'reason_id' =>
                                                            $mapping->reason_id
                                                    ]
                                                );
                                            }
                                        }
                                    }
                                }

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
                                        unset($score);
                                    }
                                }
                                unset($resultScores, $result);
                            }
                        }
                        unset($studentAssignment, $assignmentLibrary, $results);
                    }
                }
                unset($newEnrollment, $studentAssignments);

                $this->displayMemoryUses('In Loop');
            } catch (QueryException $e) {
                //$this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                //$this->newLine(1);
            }
            unset($enrollment);
        }
        $this->alert('Enrollments migration ended ');
    }

    private function PackageEnrollmentsMigrations(): void
    {
        $this->alert('Package Enrollments migration Started ');

        $packageEnrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->where(function (\Illuminate\Database\Query\Builder $builder) {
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
                            'completed' => $enrollment->complete === 'Y' ? Enrollment::COMPLETED : Enrollment::NOT_COMPLETED,                                'completed_at' => $enrollment->complete_on,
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
            $this->cleanUpMemory();
        }

        $this->alert('Package Enrollments migration ended ');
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
            'evaluation_date' => Carbon::make(
                $result->submitted_date
            )?->addDays(7),
            'submitted_file' => $result->submitted_file,
            'waive_marks' => $result->waive_marks,

            'feedback_file' => $result->feedback_file_name,
            'feedback_file_original_name' => $result->org_feedback_file_name,
            'feedback_link' => $result->org_student_file,
            'mail_notification_sent_date' => $result->mail_notification,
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
     * @param mixed $enrollment
     * @return Builder|Model
     */
    private function getNewEnrollment(mixed $enrollment): Builder|Model
    {
        return Enrollment::query()->create([
            'id' => $enrollment->id,
            'course_id' => $enrollment->course_name_id,
            'enrollment_code' => $enrollment->enrollment_code,
            'batch_id' => $enrollment->batch_name_id == 0 ? NULL : $enrollment->batch_name_id,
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
            'completed' => $enrollment->complete === 'Y' ? Enrollment::COMPLETED : Enrollment::NOT_COMPLETED,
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
    private function checkAssignmentStatus($status): int
    {
        if ($status === 'A') {
            return Assignment::STATUS_ACTIVE;
        }

        return Assignment::STATUS_DEACTIVE;
    }

    private function checkStudentAssignmentStatus(
        $isEvaluated,
        $isSubmitted,
        $status
    ): int {
        if ($isEvaluated === 'Y') {
            return StudentAssignment::STATUS_EVALUATED;
        }

        if ($isSubmitted === 'Y') {
            return StudentAssignment::STATUS_SUBMITTED;
        }

        if ($status === 'A') {
            return StudentAssignment::STATUS_ACTIVE;
        }
        if ($status === 'D') {
            return StudentAssignment::STATUS_DEACTIVE;
        }

        return StudentAssignment::STATUS_PENDING;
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
     * @param Model|Builder $newPackageEnrollment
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

    private function firstAssignmentSendLogMigrations(): void
    {
        $this->alert('First Assignment Send Log Migrations Started ');

        $logs = DB::connection('staging')
            ->table('tbl_first_assignment_send_log')
            ->orderBy('id', 'ASC')
            ->cursor();

        foreach ($logs as $log) {
            try {
                FirstAssignmentSendLog::query()->insert([
                    'id' => $log->id,
                    'enrollment_id' => $log->enrollment_id,
                    'assignment_id' => $log->assignment_id,
                    'course_id' => $log->course_id,
                    'batch_id' => $log->batch_id,
                    'first_assignment_send_at' =>
                        $log->first_assignment_send_at,
                    'status' =>
                        $log->status === 'A'
                            ? FirstAssignmentSendLog::status_1
                            : FirstAssignmentSendLog::status_2,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->created_at
                ]);
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('First Assignment Send Log Migrations ended ');
    }
}
