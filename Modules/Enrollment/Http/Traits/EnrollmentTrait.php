<?php

namespace Modules\Enrollment\Http\Traits;

use App\Events\BootcampAdditionalEnrollmentAdded;
use App\Models\DeactivatingComment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use League\Csv\Reader;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Bootcamp\Entities\Bootcamp;
use Spatie\Activitylog\Models\Activity;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\Enrollment\Emails\BootcampEnrollmentCreated;
use Modules\Enrollment\Emails\EnrollmentCreated;
use Modules\Enrollment\Emails\PackageEnrollmentCreated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Requests\EnrollmentCsvImportRequest;
use Modules\Enrollment\Http\Requests\StoreBatchRequest;
use Modules\Enrollment\Http\Requests\StoreBootcampEnrollmentRequest;
use Modules\Enrollment\Http\Requests\StorePackageEnrollmentRequest;
use Modules\Enrollment\Http\Resources\SearchEnrollmentResource;
use Modules\Enrollment\Jobs\EnrollmentActivatedJob;
use Modules\Enrollment\Jobs\EnrollmentDeactivationJob;
use Modules\Enrollment\Jobs\EnrollmentCsvDownload;
use Modules\Enrollment\Jobs\EnrollmentCsvImport;
use Modules\Enrollment\Jobs\InternationalEnrollmentBookCSVDownload;
use Modules\Enrollment\Jobs\PackageEnrollmentStudentAssignments;
use Modules\Enrollment\Jobs\RegularEnrollmentBookCSVDownload;
use Modules\Package\Entities\Package;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\Enrollment\Emails\BatchAdded;
use Modules\Student\Entities\Student;
use Modules\Enrollment\Jobs\BatchsAssignmentsJob;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Illuminate\Support\Facades\Log;
use Modules\Enrollment\Jobs\CreateEdmingleBatch;
use Illuminate\Database\QueryException;
use Modules\Enrollment\Jobs\StudentAddJob;
use Exception;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Emails\SendMailForStudentsCountInBatch;
use Modules\Enrollment\Jobs\MultipleEnrollmentBatchMigration;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\Webhook\Events\WebhookTriggered;

trait EnrollmentTrait
{
    use kanboardTrait;

    // private const ENROLLMENTS_CREATED = 'Enrollments created successfully';
    // private const EXISTS_ENROLLMENT = 'exists:enrollments,id';
    // private const MIGRATED_TO = 'Migrated to ';
    // private const CONTENT_TYPE = 'Content-Type: application/x-www-form-urlencoded';
    // private const API_KEY = '3852d91791d0dddbd1f963b8581c9d19';
    // private const MAX_LENGTH = 'max:100';
    // private const NO_COURSE_IN_BOOTCAMP = ' bootcamp does not have any courses associated with it';

    private string $enrollmentCreated = 'Enrollments created successfully';
    private string $existsEnrollment = 'exists:enrollments,id';
    private string $migratedTo = 'Migrated to ';
    private string $contentType = 'Content-Type: application/x-www-form-urlencoded';
    private string $apiKey = '3852d91791d0dddbd1f963b8581c9d19';
    private string $maxLength = 'max:100';
    private string $noCourseInBootcamp = ' bootcamp does not have any courses associated with it';

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->enrollmentRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->enrollmentRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->enrollmentRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param $request
     * @param $student
     * @return Model
     * @throws RequestException
     */
    public function createCourseEnrollment($request, $student): Model
    {
        $pass_criteria = $this->make_passing_criteria($request['course_id']);

        // this will fetch student lawsikho journey steps for coruse or bootcamp
        $dashboardJourneyStpes = $this->makeDashboardJourneySteps($request);
        // $dashboardJourneyStep = json_encode($dashboardJourneyStpes);
        $dashboardJourneyStep = $dashboardJourneyStpes->toJson();

        $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

        // get course_expiry_date
        $duration_days_count = Course::where(
            'id',
            $request['course_id']
        )->first();
        $expiry_date = Carbon::now()->addDays(
            $duration_days_count->duration_days
        );

        /**
         *  If Enrollment has batch then Generate Enrollment Code and Assign to Project
         */
        if ($request->has('batch_id')) {
            $enrollment = $this->enrollmentRepo->create([
                'course_id' => $request['course_id'],
                'reference_package' => $request['reference_package'] ?? null,
                'bootcamp_id' => $request['bootcamp_id'] ?? null,
                'bootcamp_name' => $request['bootcamp_name'] ?? null,
                'type' =>
                !is_null($request['bootcamp_id']) &&
                    !is_null($request['bootcamp_name'])
                    ? Enrollment::BOOTCAMP_ENROLLMENT
                    : Enrollment::NORMAL_ENROLLMENT,
                'batch_id' => $request['batch_id'],
                'passing_criteria' => $pass_criteria,
                'is_passing_condition_added' => $is_passing_condition_added,
                'student_id' => $student->id,
                'status' => $request['status'],
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'course_expiry_date' => $expiry_date,
                'enrollment_expire_at' => $expiry_date,
                'enrollment_code_created_at' => now(),
                'ls_order_id' => $request['ls_order_id'] ?? null,
                'dashboard_journey_steps' => $dashboardJourneyStep,
                'created_by' => $request['created_by'] ?? null
            ]);
            $this->enrollmentRepo->update($enrollment->id, [
                'batch_id' => $request['batch_id'],
                'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                    $enrollment->id,
                    $request['course_id'],
                    $request['batch_id']
                ),
                'batch_assigned_by' => auth()->user()->id ?? 2 // 2 refers to self from revenue
            ]);

            // dispatch job for late batch assignments
            if ($request->shift_assignments == 'true') {
                $userId = auth()->user()->id ?? 1;
                BatchsAssignmentsJob::dispatch($request?->all(), $enrollment->id, $userId, $student->email);
                Activity::create([
                    'log_name' => 'Enrollment Created',
                    'description' => 'Enrollment created successfully with all assignments in this batch added to this student',
                    'subject_type' => Enrollment::class,
                    'subject_id' => $enrollment->id,
                    'event' =>  'Enrollment is created',
                    'causer_type' => null,
                    'causer_id' =>  auth()->user()->id,
                    'properties' => null,
                ]);
            } else {
                Activity::create([
                    'log_name' => 'Enrollment Created',
                    'description' => 'Enrollment created successfully',
                    'subject_type' => Enrollment::class,
                    'subject_id' => $enrollment->id,
                    'event' =>  'Enrollment is created',
                    'causer_type' => null,
                    'causer_id' =>  auth()->user()->id,
                    'properties' => null,
                ]);
            }


            // if status == 1 then update enrollment edmingle batch id
            if ($request['batch_status'] == 1) {
                $edmingleBatch_id =  EdmingleBatch::where('batch_id', $request['batch_id'])
                    ->where('course_id', $enrollment->course_id)
                    ->first();
                if ($edmingleBatch_id) {
                    $this->enrollmentRepo->update($enrollment->id, [
                        'edmingle_batch_id' => $edmingleBatch_id->id,
                    ]);
                    $this->studentToEdmingleBatch($request?->all(), $edmingleBatch_id->edmingle_batch_id, $enrollment);
                }
            }
            $studentsCountInBatch = 0;
            if($request['batch_status'] == 1 || $request['batch_status'] == 2){
                $studentsCountInBatch = countBatchStudents($request['batch_id'], $request['course_id']);
            }

            if($studentsCountInBatch > 99 && $studentsCountInBatch < 104) {
                $batchName = CourseBatch::where('id', $request['batch_id'])->value('batch_date');
                $courseName = Course::where('id', $request['course_id'])->value('course_name');
                $emails = json_decode(env('SUPPORT_MAIL'), true);

                Mail::to($emails)->queue(
                    new SendMailForStudentsCountInBatch($batchName, $courseName, $studentsCountInBatch)
                );
            }
            // call method to create batch at endmingle side
            if ($request['batch_status'] == 3 || $request['batch_status'] == 2) {
                $response = $this->createEdmingleBatch($request?->all(), $enrollment, newEnrollment: 1);

                // Check if the response is an error and return it as the main API response.
                if ($response && $response['code'] !== 200) {
                    return $enrollment;
                }
            }
            return $enrollment;
        }

        /**
         *  If Couse Category Id Is Written Then Just Create Enrollment Code  without Batch
         *
         * */
        if ($duration_days_count->course_category_id == 8) {
            $enrollment = $this->enrollmentRepo->create([
                'course_id' => $request['course_id'],
                'reference_package' => $request['reference_package'] ?? null,
                'bootcamp_id' => $request['bootcamp_id'] ?? null,
                'bootcamp_name' => $request['bootcamp_name'] ?? null,
                'type' =>
                !is_null($request['bootcamp_id']) &&
                    !is_null($request['bootcamp_name'])
                    ? Enrollment::BOOTCAMP_ENROLLMENT
                    : Enrollment::NORMAL_ENROLLMENT,
                'batch_id' => null,
                'passing_criteria' => $pass_criteria,
                'is_passing_condition_added' => $is_passing_condition_added,
                'student_id' => $student->id,
                'status' => $request['status'],
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'course_expiry_date' => $expiry_date,
                'enrollment_expire_at' => $expiry_date,
                'enrollment_code_created_at' => now(),
                'ls_order_id' => $request['ls_order_id'] ?? null,
                'dashboard_journey_steps' => $dashboardJourneyStep,
                'created_by' => $request['created_by'] ?? null
            ]);
            $this->enrollmentRepo->update($enrollment->id, [
                'enrollment_code' => $this->generateEnrollmentCodeForWrittenCourse(
                    $enrollment->id
                ),
            ]);
            return $enrollment;
        }

        /***
         *  If it has no batch or if it is simple enrollment
         */
        return $this->enrollmentRepo->create([
            'course_id' => $request['course_id'],
            'reference_package' => $request['reference_package'] ?? null,
            'bootcamp_id' => $request['bootcamp_id'] ?? null,
            'bootcamp_name' => $request['bootcamp_name'] ?? null,
            'type' =>
            !is_null($request['bootcamp_id']) &&
                !is_null($request['bootcamp_name'])
                ? Enrollment::BOOTCAMP_ENROLLMENT
                : Enrollment::NORMAL_ENROLLMENT,
            'passing_criteria' => $pass_criteria,
            'is_passing_condition_added' => $is_passing_condition_added,
            'student_id' => $student->id,
            'status' => $request['status'],
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'course_expiry_date' => $expiry_date,
            'ls_order_id' => $request['ls_order_id'] ?? null,
            'dashboard_journey_steps' => $dashboardJourneyStep,
            'created_by' => $request['created_by'] ?? null
        ]);
    }

    public function make_passing_criteria($course_id)
    {
        $course = Course::find($course_id);
        $data = null;

        $courseCriteria = CourseCriteria::query()
            ->where('course_id', $course_id)
            ->first();

        if ($courseCriteria) {
            $data = [
                [
                    'id' => '' . $courseCriteria['id'] . '',
                    'course_id' => '' . $courseCriteria['course_id'] . '',
                    'totalExercise' =>
                    '' . $courseCriteria['minimum_exercises'] . '',
                    'perSubMarks' =>
                    '' . $courseCriteria['each_exercises_marks'] . '',
                    'subjectiveTotalMark' =>
                    '' .
                        $courseCriteria['minimum_exercises'] *
                        $courseCriteria['each_exercises_marks'] .
                        '',
                    'minSubjectiveAssignment' =>
                    '' .
                        ceil(
                            ($courseCriteria['minimum_exercises'] *
                                $courseCriteria['min_attempt_exercises_percent']) /
                                100
                        ) .
                        '',
                    'minSubjectiveAssignmentPercent' =>
                    '' .
                        $courseCriteria['min_attempt_exercises_percent'] .
                        '',
                    'totalWrittenAssignment' =>
                    '' . $courseCriteria['no_writing_assignments'] . '',
                    'perWriMarkrs' =>
                    '' . $courseCriteria['writing_assignments_marks'] . '',
                    'writtenTotalMarks' =>
                    '' .
                        $courseCriteria['no_writing_assignments'] *
                        $courseCriteria['writing_assignments_marks'] .
                        '',
                    'lms_mcq' => '' . $courseCriteria['lms_mcq'] . '',
                    'minTotalPassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'wittenPassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'subjectivePassPercent' =>
                    '' . $courseCriteria['pass_marks_needed_percent'] . '',
                    'pass_marks_needed' =>
                    '' . $courseCriteria['pass_marks_needed'] . '',
                    'totalMarks' => '' . $courseCriteria['total_marks'] . '',
                    'subTotalMarksForPass' =>
                    '' .
                        ($courseCriteria['minimum_exercises'] *
                            $courseCriteria['each_exercises_marks'] *
                            $courseCriteria['min_attempt_exercises_percent']) /
                        100 .
                        '',
                    'added_date' => $courseCriteria['created_at'],
                    'modified_date' => $courseCriteria['updated_at']
                ]
            ];
        } elseif ($course->course_category_id) {
            $fetchCourseCategoryCriteria = CourseCategoryCriteria::query()
                ->where('category_id', $course->course_category_id)
                ->first();
            if ($fetchCourseCategoryCriteria) {
                $data = [
                    [
                        'id' => '' . $fetchCourseCategoryCriteria['id'] . '',
                        'category_id' =>
                        '' .
                            $fetchCourseCategoryCriteria['category_id'] .
                            '',
                        'totalExercise' =>
                        '' .
                            $fetchCourseCategoryCriteria['minimum_exercises'] .
                            '',
                        'perSubMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['each_exercises_marks'] .
                            '',
                        'subjectiveTotalMark' =>
                        '' .
                            $fetchCourseCategoryCriteria['minimum_exercises'] *
                            $fetchCourseCategoryCriteria['each_exercises_marks'] .
                            '',
                        'minSubjectiveAssignment' =>
                        '' .
                            ceil(
                                ($fetchCourseCategoryCriteria['minimum_exercises'] *
                                    $fetchCourseCategoryCriteria['min_attempt_exercises_percent']) /
                                    100
                            ) .
                            '',
                        'minSubjectiveAssignmentPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['min_attempt_exercises_percent'] .
                            '',
                        'totalWrittenAssignment' =>
                        '' .
                            $fetchCourseCategoryCriteria['no_writing_assignments'] .
                            '',
                        'perWriMarkrs' =>
                        '' .
                            $fetchCourseCategoryCriteria['writing_assignments_marks'] .
                            '',
                        'writtenTotalMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['no_writing_assignments'] *
                            $fetchCourseCategoryCriteria['writing_assignments_marks'] .
                            '',
                        'lms_mcq' =>
                        '' . $fetchCourseCategoryCriteria['lms_mcq'] . '',
                        'minTotalPassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'wittenPassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'subjectivePassPercent' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed_percent'] .
                            '',
                        'pass_marks_needed' =>
                        '' .
                            $fetchCourseCategoryCriteria['pass_marks_needed'] .
                            '',
                        'totalMarks' =>
                        '' .
                            $fetchCourseCategoryCriteria['total_marks'] .
                            '',
                        'subTotalMarksForPass' =>
                        '' .
                            ($fetchCourseCategoryCriteria['minimum_exercises'] *
                                $fetchCourseCategoryCriteria['each_exercises_marks'] *
                                $fetchCourseCategoryCriteria['min_attempt_exercises_percent']) /
                            100 .
                            '',
                        'added_date' =>
                        $fetchCourseCategoryCriteria['created_at'],
                        'modified_date' =>
                        $fetchCourseCategoryCriteria['updated_at']
                    ]
                ];
            }
        }

        return json_encode($data);
    }

    /**
     * @param int $enrollmentId
     * @param int $courseId
     * @param int $batchId
     * @return string
     */
    protected function generateEnrollmentCodeForCourse(
        int $enrollmentId,
        int $courseId,
        int $batchId
    ): string {
        return 'LS/' . $courseId . '/' . $batchId . '/' . $enrollmentId;
    }


    /***
     * Generate Code For Bootcamp Written Course
     * @author Dipanjan
     * Date 20th April
     */
    protected function generateEnrollmentCodeForWrittenCourse(
        int $enrollmentId,
    ): string {
        return 'LS/BWAP/' . $enrollmentId;
    }


    public function updateStudentCourseEnrollment(
        $enrollment_with_order_id,
        $student,
        $request
    ) {
        Enrollment::query()
            ->where('ls_order_id', $enrollment_with_order_id->ls_order_id)
            ->update([
                'student_id' => $student->id,
                'batch_id' => $request->batch_id ?? $enrollment_with_order_id->batch_id
            ]);
        return Enrollment::query()->find($enrollment_with_order_id->id);
    }

    public function updateStudentSingleCourseEnrollmentFromLawsikho(
        $enrollment_with_order_id,
        $student,
        $request
    ) {
        Enrollment::query()
            ->where('ls_order_id', $enrollment_with_order_id->ls_order_id)
            ->update([
                'student_id' => $student->id,
                'status' => Enrollment::ACTIVE
            ]);
        $student->update(['status' => Student::ACTIVE]);
        return Enrollment::query()->find($enrollment_with_order_id->id);
    }

    public function updateStudentCourseEnrollmentFromLawsikho(
        $enrollment_with_order_id,
        $student
    ) {
        Enrollment::query()
            ->where('ls_order_id', $enrollment_with_order_id->ls_order_id)
            ->update([
                'student_id' => $student->id,
                'status' => Enrollment::ACTIVE
            ]);
        $student->update(['status' => Student::ACTIVE]);
        return Enrollment::query()->find($enrollment_with_order_id->id);
    }

    /**
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $request = request();

        EnrollmentCsvDownload::dispatch(
            $request?->user(),
            $request?->all()
        )->onQueue('default_medium');

        return apiResponse('', 'Enrollment Csv file exporting started');
    }

    public function exportBooksList()
    {
        $request = request();
        if (request()?->has('type') && request('type') === 'international') {
            InternationalEnrollmentBookCSVDownload::dispatch(
                $request?->user(),
                $request?->all()
            );
            return apiResponse(
                '',
                'International Enrollment Book Csv file exporting started',
                'success'
            );
        }

        RegularEnrollmentBookCSVDownload::dispatch(
            $request?->user(),
            $request?->all()
        );
        return apiResponse(
            '',
            'Enrollment Book Csv file exporting started',
            'success'
        );
    }

    /**
     * @param EnrollmentCsvImportRequest $request
     * @return JsonResponse
     */
    public function importFile(
        EnrollmentCsvImportRequest $request
    ): JsonResponse {
        $file = $request->file('file');

        $reader = Reader::createFromString($file->getContent());

        $reader->setHeaderOffset(0);

        Validator::make(
            ['header' => $reader->getHeader()],
            [
                'header.*' => [
                    'required',
                    'in:Course,Full Name,Email,Phone,Batch,Reference Package'
                ]
            ]
        )->validate();

        Validator::make(
            [
                'email' => collect(
                    $reader->fetchColumnByName('Email')
                )->toArray(),
                'full_name' => collect(
                    $reader->fetchColumnByName('Full Name')
                )->toArray(),
                'phone' => collect(
                    $reader->fetchColumnByName('Phone')
                )->toArray(),
                'batch' => collect(
                    $reader->fetchColumnByName('Batch')
                )->toArray(),
                'course' => collect(
                    $reader->fetchColumnByName('Course')
                )->toArray(),
                'reference_package' => collect(
                    $reader->fetchColumnByName('Reference Package')
                )->toArray()
            ],
            [
                'email.*' => ['required', 'email'],
                'full_name.*' => ['required', 'string', 'max:255'],
                'phone.*' => ['required'],
                'course.*' => ['required', 'exists:courses,id'],
                'batch.*' => ['required', 'exists:course_batches,id'],
                'reference_package.*' => ['nullable', 'exists:packages,id']
            ]
        )->validate();

        $user = auth()->user();
        $fileName =
            $user?->first_name .
            '_' .
            uniqid('imp', false) .
            '_' .
            time() .
            '.' .
            $file->getClientOriginalExtension();

        $file->storeAs('imports/enrollments', $fileName, 's3');

        EnrollmentCsvImport::dispatch(
            $user,
            Storage::disk('s3')->url("imports/enrollments/{$fileName}"),
            $file->getContent(),
            $request->getClientIp(),
            $this->studentRepository,
            $this->enrollmentRepo
        )->onQueue('default_high');

        return $this->apiResponse(
            '',
            'Enrollments creation started by csv file'
        );
    }

    /**
     * @return JsonResponse
     */
    public function total(): JsonResponse
    {
        return $this->apiResponse([
            'total' => $this->enrollmentRepo->total(),
            'active' => $this->enrollmentRepo->active(),
            'deactive' => $this->enrollmentRepo->deactive()
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function activate(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'ids' => ['required', 'array'],
            'ids.*' => ['required', $this->existsEnrollment],
            'comment' => ['required', $this->maxLength]
        ])->validate();
        $this->enrollmentRepo->activate($data['ids']);

        // STORE WHO IS ACTIVATING THE ENROLLMENT WITH COMMENT
        foreach ($data['ids'] as $value) {
            Activity::create([
                'log_name' => 'Enrollments Activated',
                'description' => $data['comment'],
                'subject_type' => 'Modules\Enrollment\Entities\Enrollment',
                'event' => 'Enrollment Activated',
                'subject_id' => $value,
                'causer_type' => 'Modules\User\Entities\User',
                'causer_id' => auth()->user()->id,
                'properties' => json_encode($value)
            ]);
        }

        // get all the enrollments with the ids

        $enrollments = Enrollment::query()
            ->with([
                'student' => function ($query) {
                    $query->select('id', 'full_name', 'email');
                }
            ])
            ->select(['id', 'student_id'])
            ->whereIn('id', $data['ids'])
            ->get();

        EnrollmentActivatedJob::dispatch($enrollments)->onQueue('default_high');

        // dispatch the job for add students in edmingle when enrollments are activated
        StudentAddJob::dispatch($enrollments, $request?->all())->onQueue('default_high');


        return $this->apiResponse([], 'Enrollment activated successfully');
    }

    //Added By Rajdeep

    public function deactivate(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'ids' => ['required', 'array'],
            'ids.*' => ['required', $this->existsEnrollment],
            'comment' => ['required', $this->maxLength]
        ])->validate();

        $this->enrollmentRepo->enrolldeactivate($data['ids']);

        // STORE WHO IS DEACTIVATING THE ENROLLMENT WITH COMMENT
        foreach ($data['ids'] as $value) {
            Activity::create([
                'log_name' => 'Enrollment Deactivated',
                'description' => $data['comment'],
                'subject_type' => 'Modules\Enrollment\Entities\Enrollment',
                'event' => 'Enrollment Deactivated',
                'subject_id' => $value,
                'causer_type' => 'Modules\User\Entities\User',
                'causer_id' => auth()->user()->id,
                'properties' => json_encode($value)
            ]);
        }

        



        // get all the enrollments with the ids

        $enrollments = Enrollment::query()
            ->with([
                'student' => function ($query) {
                    $query->select('id', 'full_name', 'email');
                }
            ])
            ->select(['id', 'student_id'])
            ->whereIn('id', $data['ids'])
            ->get();

        EnrollmentDeactivationJob::dispatch($enrollments)->onQueue('default_high');

        return $this->apiResponse([], 'Enrollment deactivated successfully');
    }

    //End By Rajdeep

    public function deactivate_comment($enrollment_id, $data)
    {
        $dea_comment = new DeactivatingComment();
        $dea_comment->comment = $data['comment'];
        $dea_comment->status = $data['status'];
        $dea_comment->created_by = $data['updated_by'];
        $dea_comment->commentable_type =
            'Modules\Enrollment\Entities\Enrollment';
        $dea_comment->commentable_id = $enrollment_id;
        $dea_comment->save();
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function certify(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'enrollment_ids' => ['required', 'array'],
            'enrollment_ids.*' => ['required', $this->existsEnrollment]
        ])->validate();

        $this->enrollmentRepo->updateCertifiedStatus(
            $data['enrollment_ids'],
            auth()->user()->id
        );

        $this->triggerEnrollmentCertifyEvent($data['enrollment_ids'], 'Enrollment.Certified');

        return $this->apiResponse([], 'Enrollments certified successfully');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function updateCertifiedStatus(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'enrollment_id' => ['required', $this->existsEnrollment],
            'status' => [
                'required',
                Rule::in([Enrollment::CERTIFIED, Enrollment::NOT_CERTIFIED])
            ]
        ])->validate();

        $this->enrollmentRepo->update($data['enrollment_id'], [
            'is_certified' => $data['status'],
            'certified_by' => ($data['status'] = Enrollment::NOT_CERTIFIED
                ? null
                : auth()->user()->id),
            'certified_datetime' => ($data['status'] = Enrollment::NOT_CERTIFIED
                ? null
                : now())
        ]);

        return $this->apiResponse([], 'Enrollment status updated successfully');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function unCertify(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'enrollment_ids' => ['required', 'array'],
            'enrollment_ids.*' => [
                'required_with:enrollment_ids',
                $this->existsEnrollment
            ]
        ])->validate();

        $this->enrollmentRepo->updateEnrollmentToUnCertifiedStatus(
            $data['enrollment_ids']
        );

        return $this->apiResponse([], 'Enrollments un certified successfully');
    }

    /**
     * @param StoreBatchRequest $request
     * @return JsonResponse
     */
    public function addBatch(StoreBatchRequest $request): mixed
    {
        // $request['status'] == 3 new batch
        // $request['status'] == 2 batch is at AP but not at Edmingle batch
        // $request['status'] == 1 batch at both only update enrollment column
        try {
            DB::beginTransaction();

            $request->request->add(['added_by' => auth()->user()->id]);
            if ($request['status'] == 3) {
                $newBatch = $this->createNewBatch($request);
                $request->request->add(['batch_id' => $newBatch->id]);
            } else {
                $batchId = CourseBatch::where('batch_date', $request['batch_title'])->first();
                $request->request->add(['batch_id' => $batchId->id]);
            }
            // return $request['batch_id'];
            $count_enrollment = count($request->enrollment_ids);
            $batchNotAddedForFewEnrollment = false;
            foreach ($request->enrollment_ids as $enrollment) {
                $dbEnrollment = $this->enrollmentRepo->findById($enrollment);

                $newEnrollment = null;
                if ($dbEnrollment !== null) {

                    // get course_expiry_date
                    $duration_days_count = Course::query()
                        ->where('id', $dbEnrollment->course_id)
                        ->first();
                    $expiry_date = Carbon::now()->addDays(
                        $duration_days_count?->duration_days
                    );
                    if ($dbEnrollment->package_id) {
                        //check if Package is eligable for adding batch
                        if (
                            $dbEnrollment->batch_assigning_eligibility !=
                            Enrollment::ELIGIBLE
                        ) {
                            continue;
                        }

                        // check if same course, batch exist for same student
                        $check = Enrollment::where(
                            'course_id',
                            $dbEnrollment->course_id
                        )
                            ->where('batch_id', $request->batch_id)
                            ->where('student_id', $dbEnrollment->student_id)
                            ->where('status', '!=', Enrollment::PENDING)
                            ->first();
                        if ($check) {
                            return $this->apiResponse(
                                '',
                                'This Student Is Already Enrolled with same batch for this course which enrollment is active, Please try with another batch',
                                'error',
                                422
                            );
                        }
                        $newEnrollment = $this->enrollmentRepo->create([
                            'course_id' => $dbEnrollment->course_id,
                            'batch_id' => $request->batch_id,
                            'package_id' => $dbEnrollment->package_id,
                            'student_id' => $dbEnrollment->student_id,
                            'batch_assigned_by' => auth()->user()->id,
                            'type' => Enrollment::PACKAGE_BATCH_ENROLLMENT,
                            'batch_assigning_eligibility' =>
                            Enrollment::NOT_ELIGIBLE,
                            'passing_criteria' =>
                            $dbEnrollment->passing_criteria,
                            'is_passing_condition_added' =>
                            $dbEnrollment->is_passing_condition_added,
                            'status' => Enrollment::ACTIVE,
                            'is_certified' => Enrollment::NOT_CERTIFIED,
                            'course_expiry_date' => $expiry_date,
                            'enrollment_expire_at' => $expiry_date,
                            'enrollment_code_created_at' => now(),
                            'created_by' => auth()->user()->id,
                            'comment' => $request->comment,
                        ]);
                        //updating New enrollment's enrollment_code
                        $this->enrollmentRepo->update($newEnrollment->id, [
                            'enrollment_code' => $this->generateEnrollmentCodeForPackageBatch(
                                $newEnrollment->id,
                                $newEnrollment->course_id,
                                $newEnrollment->batch_id,
                                $dbEnrollment->package_id
                            )
                        ]);

                        //updating Original package enrollment's batch_assigning_eligibility
                        $this->enrollmentRepo->update($dbEnrollment->id, [
                            'batch_assigning_eligibility' =>
                            Enrollment::NOT_ELIGIBLE
                        ]);



                        // return $newEnrollment;
                        // });
                    } else {
                        // check if same course, batch exist
                        $enrollment_data = Enrollment::where(
                            'course_id',
                            $dbEnrollment->course_id
                        )
                            ->where('batch_id', $request['batch_id'])
                            ->where('student_id', $dbEnrollment->student_id)
                            ->where('status', '!=', Enrollment::PENDING)
                            ->first();
                        if ($enrollment_data) {
                            if ($count_enrollment == 1) {
                                return $this->apiResponse(
                                    '',
                                    'This Student Is Already Enrolled with same batch for this course which enrollment is active, Please try with another batch',
                                    'error',
                                    422
                                );
                            } else {
                                $batchNotAddedForFewEnrollment = true;
                            }
                        } else {
                            $this->enrollmentRepo->update($enrollment, [
                                'batch_id' => $request['batch_id'],
                                'comment' => $request['comment'],
                                'batch_assigned_by' => auth()->user()->id,
                                'enrollment_expire_at' => $expiry_date,
                                'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                                    $enrollment,
                                    $dbEnrollment->course->id,
                                    $request['batch_id']
                                ),
                                'enrollment_code_created_at' => now()
                            ]);
                        }
                    }
                }

                // update data in revenue api for batch assign proces
                $batchDate = CourseBatch::where('id', $request->batch_id)->first();
                $this->updateDateForRevenue($dbEnrollment, $batchDate->batch_date, $request->batch_id);


                // Assign all the assignment of this batch to this student
                if ($request->shift_batch == 'true') {
                    $dbEnrollment->package_id ?
                        $this->oldBatchAssignemnts($dbEnrollment, $request, $newEnrollment->id)
                        : $this->oldBatchAssignemnts($dbEnrollment, $request);
                } else {
                    $this->addActivityLog($dbEnrollment);
                }

                // if status == 1 then update enrollment edmingle batch id
                if ($request['status'] == 1) {
                    if ($count_enrollment > 1) {
                        $uniqueCourseIds = Enrollment::selectRaw('MAX(id) as max_id, course_id')
                            ->whereIn('id', $request['enrollment_ids'])
                            ->groupBy('course_id')
                            ->get()->count();
                        if ($uniqueCourseIds > 1) {
                            return apiResponse(
                                '',
                                'Batch cannot be added for multiple courses',
                                'error',
                                409
                            );
                        }
                    }
                    $edmingleBatch_id =  EdmingleBatch::where('batch_id', $request['batch_id'])
                        ->where('course_id', $dbEnrollment->course_id)
                        ->first();
                    if ($edmingleBatch_id) {
                        $dbEnrollment->update([
                            'edmingle_batch_id' => $edmingleBatch_id->id
                        ]);
                        $this->assignStudentToEdmingleBatch($request?->all(), $edmingleBatch_id->edmingle_batch_id, $dbEnrollment);
                    }
                }
            }
            $studentsCountInBatch = 0;
            if($request['status'] == 1 || $request['status'] == 2) {
                $studentsCountInBatch = countBatchStudents($request['batch_id'], $dbEnrollment->course_id);

            }
            $batchDate = CourseBatch::where('id', $request->batch_id)->first();
            $batch_name = $batchDate->batch_date;
            $course_name = $dbEnrollment->course->course_name;
            $studentName = $dbEnrollment->student->full_name;
            Mail::to([$dbEnrollment->student->email])->cc(env('ADMIN_EMAIL_ID'))->queue(
                new BatchAdded($batch_name, $course_name, $studentName) //we might nee to add course and enrollment code here
            );
            // dispatch job to create batch at endmingle side
            if ($request['status'] == 3 || $request['status'] == 2) {
                if ($count_enrollment > 1) {
                    // $response = $this->test($request?->all(),$dbEnrollment);
                    // return $response;
                    $uniqueCourseIds = Enrollment::selectRaw('MAX(id) as max_id, course_id')
                        ->whereIn('id', $request['enrollment_ids'])
                        ->groupBy('course_id')
                        ->get()->count();
                    if ($uniqueCourseIds > 1) {
                        return apiResponse(
                            '',
                            'Batch cannot be added for multiple courses',
                            'error',
                            409
                        );
                    }
                    CreateEdmingleBatch::dispatch($request?->all(), $this->enrollmentRepo)->onQueue('default_medium');
                } else {
                    if ($dbEnrollment->package_id) {
                        $response = $this->createEdmingleBatch($request?->all(), $newEnrollment);
                    } else {
                        $response = $this->createEdmingleBatch($request?->all(), $dbEnrollment);
                    }
                    if ($response && $response['code'] !== 200) {
                        DB::rollBack();
                        return apiResponse(
                            [],
                            'Batch is not added at edmingle, because of some issue at edmingle side api',
                            409
                        );
                    }
                }
            }
            if($dbEnrollment->package_id){
                $this->triggerEventForBatch($newEnrollment, 'Batch.Add', null, $request->comment,$request);
            }else{
                $this->triggerEventForBatch($dbEnrollment, 'Batch.Add', null, $request->comment,$request);
            }
            // $this->triggerEventForBatch($dbEnrollment, 'Batch.Add', null, $request->comment,$request);
            DB::commit();

            if($studentsCountInBatch > 99 && $studentsCountInBatch < 104) {
                $emails = json_decode(env('SUPPORT_MAIL'), true);
                Mail::to($emails)->queue(
                    new SendMailForStudentsCountInBatch($batch_name, $course_name, $studentsCountInBatch)
                );
            }
            if ($batchNotAddedForFewEnrollment == true) {
                return $this->apiResponse(
                    [],
                    'Batch id added to few enrollments successfully but for few enrollments batch is not added because that stduent is alreay enrolled with same batch for this course with active enrollment'
                );
            } else {
                return $this->apiResponse(
                    [],
                    'Batch id added to enrollments successfully'
                );
            }
        } catch (QueryException $e) {
            if ($e->errorInfo[1] === 1062) {
                DB::rollBack();
                return $this->apiResponse(
                    [],
                    'Batch is already exist',
                    400
                );
            } else {
                return $this->apiResponse(
                    ['error' => 'Database query error'],
                    500
                );
            }
        } catch (\Exception $e) {
            // Handle other exceptions
            DB::rollBack();
            log::info($e->getMessage());
            return $this->apiResponse(['error' => 'An error occurred. please connect with support team'], 500);
        }
    }

    /**
     * @param int $enrollmentId
     * @param int $courseId
     * @param int $batchId
     * @param int $packageId
     * @return string
     */
    protected function generateEnrollmentCodeForPackageBatch(
        int $enrollmentId,
        int $courseId,
        int $batchId,
        int $packageId
    ): string {
        $package = Package::query()->find($packageId);

        $packageCode =
            collect(explode(' ', ucwords($package->name)))
            ->map(function ($word) {
                return substr($word, 0, 1);
            })
            ->implode('') . 'P';

        return 'LS/' .
            $packageCode .
            '/' .
            $courseId .
            '/' .
            $batchId .
            '/' .
            $enrollmentId;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchEnrollmentResource::collection(
            $this->enrollmentRepo->searchEnrollments()
        )->additional([
            'meta' => [
                'total' => $this->enrollmentRepo->searchEnrollmentsCount()
            ]
        ]);
    }

    /**
     * @param StorePackageEnrollmentRequest $request
     * @return JsonResponse
     */
    public function storePackageEnrollment(
        StorePackageEnrollmentRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id ?? 1]);

        // Getting all the course that are associated with the Package

        $packageCourses = $this->packageCourseMappingRepo->coursesWithSpecificPackage(
            $request['package_id']
        );

        foreach ($packageCourses as $course) {
            $this->createPackageEnrollment(
                $request,
                $course->course_id,
                $request['package_id']
            );
        }

        if (count($packageCourses) > 0) {
            // get enrollment data
            $enrollment = Enrollment::query()
                ->where('package_id', $request['package_id'])
                ->where('student_id', $request->student_id)
                ->whereNotNull('package_id')
                ->whereNull('batch_id')
                ->whereNull('bootcamp_id')
                ->whereNull('bootcamp_name')
                ->orderBy('id', 'DESC')
                ->first();

            if ($enrollment) {
                Mail::to($enrollment->fresh()->student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                    new PackageEnrollmentCreated($enrollment?->fresh())
                );
            }
            $this->triggerEventForPackage($enrollment, 'Package.Enrollment.AP');
        }

        

        return $this->apiResponse(
            [],
            $this->enrollmentCreated,
            statusCode: 201
        );
    }

    /**
     * @param StoreBootcampEnrollmentRequest $request
     * @return JsonResponse
     * @throws \Throwable
     */
    public function storeBootcampEnrollment(
        StoreBootcampEnrollmentRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id ?? 1]);

        // Getting all the course that are associated with the Bootcamp
        $bootcampCourses = Http::get(
            config('services.lawsikho.url') .
                '/api/v1/enrollmentForm/getOfferBundle?id=' .
                $request['bootcamp_id']
        );

        //get bootcamp with $request['bootcamp_id']
        $bootcamp = Bootcamp::query()->find($request['bootcamp_id']);

        $request->request->add([
            'bootcamp_name' => $bootcamp->name,
            'status' => Enrollment::ACTIVE
        ]);

        // checking if the email exists in students table
        if (
            $student = $this->studentRepository->find(
                'email',
                $request['student_email']
            )
        ) {
            if (
                $bootcampCourses->status() === 200 &&
                $bootcampCourses->json()['status'] === 200 &&
                count($bootcampCourses->json()['data']['course']) > 0
            ) {
                $courses = $bootcampCourses->json()['data']['course'];

                $writtenCourses = $bootcampCourses->json()['data']['written_course'];

                // creating simple course enrollments

                if (count($courses) <= 0) {
                    return $this->apiResponse(
                        [],
                        $bootcamp->name .
                            $this->noCourseInBootcamp,
                        'error',
                        422
                    );
                }

                // CHECK IF THIS BOOTCAMP IS ALREADY ASSOCIATED WITH THIS STUDENT
                $enrollment = Enrollment::where('student_id', $student->id)->where('bootcamp_id', $request->bootcamp_id)->first();
                if ($enrollment) {
                    return $this->apiResponse(
                        [],
                        $bootcamp->name .
                            ' bootcamp already associated with this student',
                        'error',
                        422
                    );
                }

                $enrollment = $this->createEnrollmentsForBootcamp(
                    $courses,
                    $request,
                    $student
                );

                // sending the mail
                Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                    new BootcampEnrollmentCreated($bootcamp->name, $student)
                );

                // creating written course enrollments
                $writtenCourseEnrollment = $this->createEnrollmentsForBootcamp(
                    $writtenCourses,
                    $request,
                    $student
                );

                // trigger the bootcamp enrollment created event
                $this->triggerBootcampEnrollmentEvent($student, $enrollment, 'Bootcamp.Enrollment.AP', $bootcamp->name, $writtenCourseEnrollment);

                return $this->apiResponse(
                    [],
                    $this->enrollmentCreated,
                    statusCode: 201
                );
            }
            return $this->apiResponse(
                [],
                $bootcamp->name .
                    $this->noCourseInBootcamp,
                'error',
                422
            );
        }



        if (
            $bootcampCourses->status() === 200 &&
            $bootcampCourses->json()['status'] === 200 &&
            count($bootcampCourses->json()['data']['course']) > 0
        ) {
            $student = $this->studentRepository->create([
                'full_name' => $request['student_name'],
                'reg_code' => ' ',
                'email' => $request['student_email'],
                'phone' => $request['student_phone'],
                'password' => $this->studentController->generatePassword([
                    'full_name' => $request['student_name'],
                    'email' => $request['student_email']
                ]),
                'country_id' => $request['country_id'],
                'status' => Student::ACTIVE,
                'created_by' => $request['created_by']
            ]);

            $student->update([
                'reg_code' => $this->studentController->generateRegistrationCode(
                    $student->id
                )
            ]);
            if ($student) {
                $courses = $bootcampCourses->json()['data']['course'];

                $writtenCourses = $bootcampCourses->json()['data']['written_course'];

                // creating simple course enrollments
                if (count($courses) <= 0) {
                    return $this->apiResponse(
                        [],
                        $bootcamp->name .
                            $this->noCourseInBootcamp,
                        'error',
                        422
                    );
                }

                $enrollment =  $this->createEnrollmentsForBootcamp(
                    $courses,
                    $request,
                    $student
                );

                // sending the mail
                Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                    new BootcampEnrollmentCreated($bootcamp->name, $student)
                );

                // creating written course enrollments
                $writtenCourseEnrollment = $this->createEnrollmentsForBootcamp(
                    $writtenCourses,
                    $request,
                    $student
                );

                // trigger the bootcamp enrollment created event
                $this->triggerBootcampEnrollmentEvent($student, $enrollment, 'Bootcamp.Enrollment.AP', $bootcamp->name, $writtenCourseEnrollment);
                
                return $this->apiResponse(
                    [],
                    $this->enrollmentCreated,
                    statusCode: 201
                );
            } else {
                return $this->apiResponse(
                    [],
                    'Bootcamp not created',
                    'error',
                    422
                );
            }
        } else {
            return $this->apiResponse(
                [],
                $bootcamp->name .
                    $this->noCourseInBootcamp,
                'error',
                422
            );
        }

        return $this->apiResponse(
            [],
            $this->enrollmentCreated,
            statusCode: 201
        );
    }

    /**
     * @param $request
     * @param $courseId
     * @param $packageId
     */
    public function createPackageEnrollment(
        $request,
        $courseId,
        $packageId
    ): void {
        $dashboardJourneyStpes = $this->makeDashboardJourneySteps($request);
        $dashboardJourneyStpe = $dashboardJourneyStpes->toJson();

        $pass_criteria = $this->make_passing_criteria($courseId);

        $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $courseId,
            'package_id' => $packageId,
            'type' => Enrollment::PACKAGE_ENROLLMENT,
            'student_id' => $request['student_id'],
            'ls_order_id' => $request['ls_order_id'] ?? null,
            'passing_criteria' => $pass_criteria,
            'is_passing_condition_added' => $is_passing_condition_added,
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'dashboard_journey_steps' => $dashboardJourneyStpe,
            // 'country_id' =>$request['country_id'],
            'created_by' => $request['created_by'],

        ]);

        $this->enrollmentRepo->update($enrollment->id, [
            'enrollment_code' => $this->generateEnrollmentCodeForPackage(
                $enrollment->id,
                $packageId
            ),
            'enrollment_code_created_at' => now()
        ]);

        PackageEnrollmentStudentAssignments::dispatch(
            $enrollment,
            $request['created_by']
        );
    }

    /**
     * @param int $enrollmentId
     * @param int $packageId
     * @return string
     */
    public function generateEnrollmentCodeForPackage(
        int $enrollmentId,
        int $packageId
    ): string {
        $package = Package::query()->find($packageId);

        $packageCode =
            collect(explode(' ', ucwords($package->name)))
            ->map(function ($word) {
                return substr($word, 0, 1);
            })
            ->implode('') . 'P';
        return 'LS/' . $packageCode . '/' . $enrollmentId;
    }

    /**
     * @param StorePackageEnrollmentRequest $request
     * @return JsonResponse
     */
    public function store_package_enrollment_from_lawsikho(
        StorePackageEnrollmentRequest $request
    ): mixed {
        $request->request->add([
            'created_by' => auth()->user()->id ?? 1
        ]);


        // Getting all the course that are associated with the Package

        $packageCourses = $this->packageCourseMappingRepo->coursesWithSpecificPackage(
            $request['package_id']
        );
        foreach ($packageCourses as $course) {
            $this->createPackageEnrollment(
                $request,
                $course->course_id,
                $request['package_id']
            );
        }
        
        if (count($packageCourses) > 0) {
            // get enrollment data
            $enrollment = Enrollment::query()
                ->where('package_id', $request['package_id'])
                ->where('student_id', $request->student_id)
                ->whereNotNull('package_id')
                ->whereNull('batch_id')
                ->whereNull('bootcamp_id')
                ->whereNull('bootcamp_name')
                ->orderBy('id', 'DESC')
                ->first();
                $this->triggerPackageEnrollmentEvent($request,$enrollment, 'Package.Enrollment.Lawsikho');
            if ($enrollment) {
                Mail::to($enrollment->fresh()->student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                    new PackageEnrollmentCreated($enrollment?->fresh())
                );
            }
        }

        return $this->apiResponse(
            [],
            'Package Enrollments created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Request $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function updateMcq(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {
        $data = Validator::make($request->all(), [
            'mcq_score' => ['required', 'numeric', 'min:1', $this->maxLength],
            'mcq_completed' => [
                'required',
                Rule::in([
                    Enrollment::MCQ_COMPLETED,
                    Enrollment::MCQ_NOT_COMPLETED
                ])
            ]
        ])->validate();

        $enrollment->update($data);

        return apiResponse([], 'Enrollment mcq score updated successfully');
    }

    /**
     * @return JsonResponse
     */
    public function enrollmentsDashboardData(): JsonResponse
    {
        return Cache::remember(
            'dashboard.student_assignments.data',
            60 * 30,
            function () {
                $sevenDaysEnrollment = $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                    7
                );
                $sevenDaysStudent = $this->studentRepository->totalStudentsForLastSpecificDays(
                    7
                );

                $thirtyDaysEnrollment = $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                    30
                );
                $thirtyDaysStudent = $this->studentRepository->totalStudentsForLastSpecificDays(
                    30
                );

                $ninetyDaysEnrollment = $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                    90
                );
                $ninetyDaysStudent = $this->studentRepository->totalStudentsForLastSpecificDays(
                    90
                );

                return apiResponse([
                    'total' => $this->enrollmentRepo
                        ->allWithSearchWithOutPagination()
                        ->count(),
                    'students' => $this->studentRepository->totalStudents(),
                    'bar' => [
                        [
                            'Days',
                            'Enrollment',
                            '{role: "annotation"}',
                            'Student',
                            '{role: "annotation"}'
                        ],
                        [
                            '7 days',
                            $sevenDaysEnrollment,
                            "$sevenDaysEnrollment",
                            $sevenDaysStudent,
                            "$sevenDaysStudent"
                        ],
                        [
                            '30 days',
                            $thirtyDaysEnrollment,
                            "$thirtyDaysEnrollment",
                            $thirtyDaysStudent,
                            "$thirtyDaysStudent"
                        ],
                        [
                            '90 days',
                            $ninetyDaysEnrollment,
                            "$ninetyDaysEnrollment",
                            $ninetyDaysStudent,
                            "$ninetyDaysStudent"
                        ]
                    ]
                ]);
            }
        );
    }

    /**
     * @param Request $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function migrateBatch(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {

        try {
            $request->request->add(['added_by' => auth()->user()->id]);
            if ($request['status'] == 3) {
                $newBatch = $this->createNewBatch($request);
                $request->request->add(['batch_id' => $newBatch->id]);
            } else {
                $batchId = CourseBatch::where('batch_date', $request['batch_title'])->first();
                $request->request->add(['batch_id' => $batchId->id]);
            }

            $enrollment->load('student');

            $validated = $request->validate([
                'batch_id' => 'required|exists:course_batches,id|integer',
                'comment' => 'required|string'
            ]);

            // check if same course, batch exist for same student
            $check = Enrollment::query()
                ->where('course_id', $enrollment->course_id)
                ->where('batch_id', $validated['batch_id'])
                ->where('student_id', $enrollment->student_id)
                ->where('status', '!=', Enrollment::PENDING)
                ->first();

            if ($check) {
                return apiResponse(
                    '',
                    'This Student is already enrolled with same batch for this course which enrollment is active, Please try with another batch',
                    'error',
                    422
                );
            }

            $pass_criteria = $this->make_passing_criteria($enrollment->course_id);

            $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

            // get course_expiry_date
            $course = Course::query()
                ->where('id', $enrollment->course_id)
                ->first();

            $expiry_date = Carbon::now()->addDays($course?->duration_days);
            $studentsCountInBatch = 0;
            if($request['status'] == 1 || $request['status'] == 2) {
                $studentsCountInBatch = countBatchStudents($request['batch_id'], $enrollment->course_id);
            }

            DB::transaction(function () use (
                $expiry_date,
                $is_passing_condition_added,
                $pass_criteria,
                $validated,
                $enrollment,
                $request
            ) {
                $newEnrollment = $this->enrollmentRepo->create([
                    'course_id' => $enrollment->course_id,
                    'reference_package' => $enrollment->reference_package,
                    'bootcamp_id' => $enrollment->bootcamp_id,
                    'bootcamp_name' => $enrollment->bootcamp_name,
                    'batch_assigned_by' => auth()->user()->id,
                    'type' => $enrollment->type,
                    'batch_id' => $validated['batch_id'],
                    'passing_criteria' => $pass_criteria,
                    'is_passing_condition_added' => $is_passing_condition_added,
                    'student_id' => $enrollment->student_id,
                    'status' => $enrollment->status,
                    // 'is_certified' => $enrollment->is_certified,
                    'course_expiry_date' => $expiry_date,
                    'enrollment_code_created_at' => now(),
                    'enrollment_expire_at' => $expiry_date,
                    'ls_order_id' => $enrollment->ls_order_id,
                    'created_by' => auth()->user()->id,
                    'package_id' => $enrollment->package_id,
                    'dashboard_journey_steps' => $enrollment->dashboard_journey_steps,
                    'comment' => $validated['comment']
                ]);

                $apiData = Enrollment::where('batch_id', $validated['batch_id'])
                    ->with(['student', 'batch'])->first();

                // update student data in revenue project
                $this->updateDateForRevenue($enrollment, $apiData->batch->batch_date, $validated['batch_id']);

                $enrollmentCode = $this->generateEnrollmentCodeForCourse(
                    $newEnrollment->id,
                    $enrollment->course_id,
                    $validated['batch_id']
                );
                $this->enrollmentRepo->update($newEnrollment->id, [
                    'batch_id' => $validated['batch_id'],
                    'enrollment_code' => $enrollmentCode,
                    'is_batch_migrated' => Enrollment::BATCH_MIGRATED
                ]);

                /**
                 * code to store the btach migration in Activity log
                 */

                // Find the second latest enrollment record
                $secondLatestEnrollment = Enrollment::where('course_id', $enrollment->course_id)
                    ->where('student_id', $enrollment->student_id)
                    ->latest('created_at')
                    ->skip(1)
                    ->first();

                if ($secondLatestEnrollment) {
                    $this->batchMigrationLog($secondLatestEnrollment, $newEnrollment, $request);
                }
                /**
                 * End of the Activity Log code
                 */
                // Attach the batch migrated tag
                $tag = Tag::query()->firstOrCreate([
                    'name' => 'Batch Migrated',
                    'type' => Tag::ENROLLMENT_TAG,
                    'status' => Tag::ACTIVE,
                    'created_by' => auth()->user()->id
                ]);
                $newEnrollment->tags()->attach($tag->id, []);

                // Comment on the previous enrollment
                $enrollment->comments()->save(
                    DeactivatingComment::query()->create([
                        'comment' =>
                        $this->migratedTo .
                            $newEnrollment->batch->batch_date .
                            ' batch with enrollment code of ' .
                            $enrollmentCode,
                        'status' => DeactivatingComment::DEACTIVE,
                        'created_by' => auth()->user()->id
                    ])
                );

                //Deactivate the previous enrollment
                $enrollment->update(['status' => Enrollment::PENDING]);

                // dispatch job for late batch assignments
                if ($request->shift_batch == 1) {
                    $this->oldBatchAssignemnts($enrollment, $request, $newEnrollment->id, 1);
                }

                // assign old assignments to new enrollment or assign new assignments
                $bootcampEnrollmentId = $newEnrollment->id;
                if ($request->shift_assignment == 1) {
                    $this->fetchNewBatchAssignemnts($enrollment, $bootcampEnrollmentId, $request);
                }

                // if batch is exist at edmingle then remove student from old batch
                if ($enrollment->edmingle_batch_id  && $enrollment->student_id) {
                    $student = Student::find($enrollment->student_id);
                    $studentLmsId = $student->lms_id;
                    $edmingleBatchId = EdmingleBatch::where('id', $enrollment->edmingle_batch_id)->first();
                    if ($edmingleBatchId) {
                        $this->removeStudentToEdmingleBatch($edmingleBatchId->edmingle_batch_id, $studentLmsId);
                    }
                }
                // if status == 1 then update enrollment edmingle batch id
                if ($request['status'] == 1) {
                    $edmingleBatch_id =  EdmingleBatch::where('batch_id', $validated['batch_id'])
                        ->where('course_id', $newEnrollment->course_id)
                        ->first();
                    if ($edmingleBatch_id) {
                        $this->enrollmentRepo->update($newEnrollment->id, [
                            'edmingle_batch_id' => $edmingleBatch_id->id,
                        ]);
                        $this->assignStudentToEdmingleBatch($request?->all(), $edmingleBatch_id->edmingle_batch_id, $newEnrollment, 1);
                    }
                }


                // call method to create batch at endmingle side
                if ($request['status'] == 3 || $request['status'] == 2) {
                    $response = $this->createEdmingleBatch($request?->all(), $newEnrollment, null, migrate: 1,);

                    // Check if the response is an error and return it as the main API response.
                    if ($response && isset($response['code']) && $response['code'] !== 200) {
                        return apiResponse(
                            '',
                            'Batch is not added at edmingle, Please try again',
                            'error',
                            409
                        );
                    }
                }
                // trigger event to send batch migrate data to student journey
                $this->triggerEventForBatch($newEnrollment, 'Batch.Migrated', $secondLatestEnrollment, $validated['comment'],$request); 
                DB::commit();
            });

            if($studentsCountInBatch > 99 && $studentsCountInBatch < 104) {
                $batchName = CourseBatch::where('id', $validated['batch_id'])->value('batch_date');
                $courseName = Course::where('id', $enrollment->course_id)->value('course_name');
                $emails = json_decode(env('SUPPORT_MAIL'), true);
                Mail::to($emails)->queue(
                    new SendMailForStudentsCountInBatch($batchName, $courseName, $studentsCountInBatch)
                );
            }

            return apiResponse('', 'Batch migrated successfully');
        } catch (QueryException $e) {
            if ($e->errorInfo[1] === 1062) {
                return $this->apiResponse(
                    [],
                    'Batch is already exist in Database',
                    400
                );
            }
            \Log::error($e->getMessage());
            return apiResponse(
                [],
                'An unexpected error occurred',
                'error',
                500
            );
        }
    }
    /**
     * @param Request $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function migrateCourse(
        Request $request,
        Enrollment $enrollment
    ): mixed {
        $enrollment->load('student');

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id|integer',
            'batch_id' => 'nullable|exists:course_batches,id|integer',
            'comment' => 'required|string'
        ]);


        // return $validated;
        // check if same course, batch exist for same student
        $check = Enrollment::query()
            ->where('course_id', $validated['course_id'])
            ->where(
                'batch_id',
                array_key_exists('batch_id', $validated)
                    ? $validated['batch_id']
                    : $enrollment->batch_id
            )
            ->where('student_id', $enrollment->student_id)
            ->where('status', '!=', Enrollment::PENDING)
            ->first();

        if ($check) {
            return apiResponse(
                '',
                'This Student is already enrolled with same batch for this course which enrollment is active, Please try with another batch',
                'error',
                422
            );
        }


        $pass_criteria = $this->make_passing_criteria($enrollment->course_id);

        $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;
        $dashboardJourneyStpes = $this->makeDashboardJourneySteps($request);
        $dashboardJourneyStep = $dashboardJourneyStpes->toJson();

        // get course_expiry_date
        $course = Course::query()
            ->where('id', $enrollment->course_id)
            ->first();

        $expiry_date = Carbon::now()->addDays($course?->duration_days);

        DB::transaction(function () use (
            $expiry_date,
            $is_passing_condition_added,
            $pass_criteria,
            $validated,
            $enrollment,
            $request,
            $dashboardJourneyStep
        ) {
            $newEnrollment = $this->enrollmentRepo->create([
                'course_id' => $validated['course_id'],
                'reference_package' => $enrollment->reference_package,
                'bootcamp_id' => $enrollment->bootcamp_id,
                'bootcamp_name' => $enrollment->bootcamp_name,
                'type' => $enrollment->type,
                'batch_assigned_by' => array_key_exists('batch_id', $validated)
                    ? auth()->user()->id
                    : null,
                'batch_id' => array_key_exists('batch_id', $validated)
                    ? $validated['batch_id']
                    : null,
                'passing_criteria' => $pass_criteria,
                'is_passing_condition_added' => $is_passing_condition_added,
                'student_id' => $enrollment->student_id,
                'status' => $enrollment->status,
                'is_certified' => $enrollment->is_certified,
                'course_expiry_date' => $expiry_date,
                'enrollment_code_created_at' => array_key_exists(
                    'batch_id',
                    $validated
                )
                    ? now()
                    : null,
                'enrollment_expire_at' => $expiry_date,
                'ls_order_id' => $enrollment->ls_order_id,
                'dashboard_journey_steps' => $dashboardJourneyStep ?? null,
                'created_by' => auth()->user()->id,
                'comment' => $validated['comment']
            ]);
            $this->triggerCourseMigrateEvent($validated,$enrollment,$newEnrollment, 'Course.Migrate.AP');
            if (array_key_exists('batch_id', $validated)) {
                $enrollmentCode = $this->generateEnrollmentCodeForCourse(
                    $newEnrollment->id,
                    $enrollment->course_id,
                    array_key_exists('batch_id', $validated)
                        ? $validated['batch_id']
                        : $enrollment->batch_id
                );
                $this->enrollmentRepo->update($newEnrollment->id, [
                    'batch_id' => array_key_exists('batch_id', $validated)
                        ? $validated['batch_id']
                        : $enrollment->batch_id,
                    'enrollment_code' => $enrollmentCode
                ]);
            }

            if (array_key_exists('batch_id', $validated)) {
                $enrollmentCode = $this->generateEnrollmentCodeForCourse(
                    $newEnrollment->id,
                    $enrollment->course_id,
                    array_key_exists('batch_id', $validated)
                        ? $validated['batch_id']
                        : $enrollment->batch_id
                );
                $this->enrollmentRepo->update($newEnrollment->id, [
                    'batch_id' => array_key_exists('batch_id', $validated)
                        ? $validated['batch_id']
                        : $enrollment->batch_id,
                    'enrollment_code' => $enrollmentCode
                ]);
            }



            // Attach the batch migrated tag
            $tag = Tag::query()->firstOrCreate([
                'name' => 'Course Migrated',
                'type' => Tag::ENROLLMENT_TAG,
                'status' => Tag::ACTIVE,
                'created_by' => auth()->user()->id
            ]);
            $newEnrollment->tags()->attach($tag->id, []);

            // Comment on the previous enrollment
            $enrollment->comments()->save(
                DeactivatingComment::query()->create([
                    'comment' =>
                    $this->migratedTo .
                        $newEnrollment->course->course_name .
                        ' course.',
                    'status' => DeactivatingComment::DEACTIVE,
                    'created_by' => auth()->user()->id
                ])
            );
            /**
             * code to store the btach migration in Activity log
             */

            // Find the second latest enrollment record
            $secondLatestEnrollment = Enrollment::where('student_id', $enrollment->student_id)
                ->latest('created_at')
                ->skip(1)
                ->first();


            if ($secondLatestEnrollment) {
                // Retrieve the batch date
                $old_course_date = Course::where('id', $secondLatestEnrollment->course_id)->value('course_name');

                $new_course_name = Course::where('id', $newEnrollment->course_id)->value('course_name');


                // Create the activity log
                Activity::create([
                    'log_name' => 'Course Migrated to ' . $new_course_name,
                    'description' => 'Course has been Migrated to ' . $new_course_name . ' course',
                    'subject_type' => Enrollment::class,
                    'event' => 'Course is migrated to other Batch',
                    'subject_id' => $secondLatestEnrollment->id,
                    'causer_id' => auth()->user()->id,
                ]);

                Activity::create([
                    'log_name' => 'Course Migration',
                    'description' => 'Course Migration Successfully from ' . $old_course_date . ' course',
                    'subject_type' => Enrollment::class,
                    'event' =>  'Course is migrated',
                    'subject_id' => $newEnrollment->id,
                    'causer_type' => null,
                    'causer_id' =>  auth()->user()->id,
                    'properties' => null,

                ]);
            }

            /**
             * End of the Activity Log code
             */



            //Deactivate the previous enrollment
            $enrollment->update(['status' => Enrollment::PENDING]);

            // if batch is exist at edmingle then remove student from old batch
            if ($enrollment->edmingle_batch_id  && $enrollment->student_id) {
                $student = Student::find($enrollment->student_id);
                $studentLmsId = $student->lms_id;
                $edmingleBatchId = EdmingleBatch::where('id', $enrollment->edmingle_batch_id)->first();
                if ($edmingleBatchId) {
                    $this->removeStudentToEdmingleBatch($edmingleBatchId->edmingle_batch_id, $studentLmsId);
                }
            }
        });



        return apiResponse('', 'Course migrated successfully');
    }

    /**
     * @param Request $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function migrateBootcamp(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {
        $validated = $request->validate([
            'bootcamp_id' => 'required|integer'
        ]);

        $bootcampEnrollments = Enrollment::query()
            ->where(
                fn(Builder $builder) => $builder
                    ->where('bootcamp_id', $validated['bootcamp_id'])
                    ->where('student_id', $enrollment->student_id)
                    ->where('status', '!=', Enrollment::PENDING)
            )
            ->get();

        $bootcampEnrollmentsThatWillBeDeActivated = Enrollment::query()
            ->where(
                fn(Builder $builder) => $builder
                    ->where('bootcamp_id', $enrollment->bootcamp_id)
                    ->where('student_id', $enrollment->student_id)
                    ->where('status', '!=', Enrollment::PENDING)
            )
            ->get();

        $bootcampName = $bootcampEnrollments->first()->bootcamp_name;

        DB::transaction(static function () use (
            $bootcampEnrollments,
            $bootcampName,
            $bootcampEnrollmentsThatWillBeDeActivated
        ) {
            foreach ($bootcampEnrollmentsThatWillBeDeActivated as $item) {
                // Comment on the previous enrollment
                $item->comments()->save(
                    DeactivatingComment::query()->create([
                        'comment' =>
                        'Migrated to ' . $bootcampName . ' bootcamp.',
                        'status' => DeactivatingComment::DEACTIVE,
                        'created_by' => auth()->user()->id
                    ])
                );

                //Deactivate the previous enrollment
                $item->update(['status' => Enrollment::PENDING]);
            }

            foreach ($bootcampEnrollments as $item) {
                // Attach the batch migrated tag
                $tag = Tag::query()->firstOrCreate([
                    'name' => 'Bootcamp Migrated',
                    'type' => Tag::ENROLLMENT_TAG,
                    'status' => Tag::ACTIVE,
                    'created_by' => auth()->user()->id
                ]);
                $item->tags()->attach($tag->id, []);
            }
        });

        return apiResponse('', 'Bootcamp migrated successfully');
    }

    protected function attachTags($request, $student)
    {
        if ($request->has('tags')) {
            $tagIds = [];
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    if (
                        !is_null(
                            Tag::query()
                                ->where('name', '=', $item['value'])
                                ->first()
                        )
                    ) {
                        $newTag = $this->tagRepo->create([
                            'type' => Tag::STUDENT_TAG,
                            'name' => $item['value'],
                            'status' => Tag::ACTIVE,
                            'created_by' => auth()->user()->id
                        ]);
                        $tagIds[] = $newTag->id;
                        //                        $student->tags()->attach($newTag->id, []);
                    }
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds[] = $tag->id;
                }
            }
            $student->tags()->sync($tagIds);
        }
    }

    /**
     * @param mixed $courses
     * @param StoreBootcampEnrollmentRequest $request
     * @param Model $student
     * @return void
     * @throws \Throwable
     */
    private function createEnrollmentsForBootcamp(
        mixed $courses,
        StoreBootcampEnrollmentRequest $request,
        Model $student
    ): void {
        foreach ($courses as $value) {
            $request->request->add(['course_id' => $value]);
            $enrollment = DB::transaction(function () use ($student, $request) {
                // Attach Tags to Student model
                $this->attachTags($request, $student);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );

                return $courseEnrollment;
            });
        }
    }

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws RequestException
     */
    public function storeBootcampAdditionalEnrollment(
        Request $request
    ): JsonResponse {
        Validator::make($request->all(), [
            'bootcamp_id' => ['required', 'exists:bootcamps,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'student_id' => ['required', 'exists:students,id']
        ])->validate();

        //check if the student is already enrolled in the bootcamp
        $enrollment = Enrollment::query()
            ->where('student_id', $request['student_id'])
            ->where('bootcamp_id', $request['bootcamp_id'])
            ->with(['student', 'course.courseBooksMapping.book'])
            ->first();

        if (!$enrollment) {
            return $this->apiResponse(
                [],
                'Student is not enrolled in the bootcamp',
                'error',
                422
            );
        }

        $request->request->add([
            'created_by' => auth()->user()->id,
            'status' => Enrollment::ACTIVE,
            'bootcamp_name' => $enrollment->bootcamp_name
        ]);

        // create the enrollment for the course and bootcamp
        $courseEnrollment = $this->createCourseEnrollment(
            $request,
            $enrollment->student
        );

        // check if the tag exists with name Additional if not then create
        $tag = Tag::query()->firstOrCreate([
            'name' => 'Additional',
            'type' => Tag::ENROLLMENT_TAG,
            'status' => Tag::ACTIVE,
            'created_by' => auth()->user()->id
        ]);

        $courseEnrollment->tags()->sync([$tag->id]);

        // fire an event that says that the additional enrollment is being added to the bootcamp
        // event(new BootcampAdditionalEnrollmentAdded($courseEnrollment));

        return $this->apiResponse(
            [],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): mixed
    {
        if (!$this->enrollmentRepo->findById($id)) {
            return apiResponse([], 'Enrollment Not Found', 'error', 404);
        }
        return $this->logOfEnrollment(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }

    // function to create batch at edmingle side
    public function createEdmingleBatch($request, $enrollment, $edminglId = null, $migrate = null, $newEnrollment = null)
    {
        try {
            $url = env('EDMINGLE_API_ENDPOINT') . 'masterbatch';

            $course = Course::find($enrollment->course_id);
            $courseEdmingleId = $course->edmingle_id;
            $courseCurriculumId = $course->curriculum_id;
            $courseName = $course->course_name;
            if ($edminglId) {
                $courseEdmingleId = $edminglId;
            }
            if ($courseEdmingleId == NULL) {
                return [
                    'status' => 'error',
                    'code' => '404',
                    'message' => 'course is not exist at edmingle side'

                ];
            }
            $data = [
                'class_name' => $request['edmingle_batch_name'],
                'tutor_id' => $request['tutor_id'],   //$request->input('tutor_id'),
                'organization_id' => config('app.EDMINGLE_ORGID') ?? 792,
                'start_date' => $request['start_date'] ?? null,
                'end_date' => $request['date_of_compilation'] ?? null,
                'courses_array' => [
                    [
                        'course_id' => $courseCurriculumId ? $courseCurriculumId : $courseEdmingleId,
                        'batch_name' => $courseName,
                        'tutor_id' => $request['tutor_id'],
                        'is_live' => '',
                        'zoom_room_waiting' => '',
                        'batch_class_count' => '',
                        'display_index' => '',
                    ],
                ],
                'bundle_id' => $courseEdmingleId,
                'individual_batch_attendance' => '',
            ];

            $headers = [
                'apikey' => config('app.EDMINGLE_APIKEY') ?? $this->apiKey,
                'ORGID' => config('app.EDMINGLE_ORGID') ?? 792,
                $this->contentType,
            ];
            // add withOptions method to disable SSL certificate verification
            $response = Http::withOptions([
                'verify' => false,
                'allow_redirects' => true
            ])
                ->withHeaders($headers)
                ->asForm()
                ->post($url, ["JSONString" => json_encode($data)]);

            $response = json_decode($response, true);
            if ($response['code'] === 200) {
                $edmingleBatchId = $response['master_batch_id'];
                if ($newEnrollment) {
                    $this->batchMapping($request, $edmingleBatchId, $enrollment);
                } else {
                    $this->edmingleBatchMapping($request, $edmingleBatchId, $enrollment, $migrate);
                }
                // save api response and request in Activity Log Table
                // convert in to json formate  the request and response data
                $jsonRequest = json_encode($data);
                $jsonResponse = json_encode($response);

                $actionBy = auth()->user();
                $description = 'if batch is not exist at edmingle side then create batch at edmingle side';
                activity()
                    ->on($enrollment)
                    ->by($actionBy)
                    ->withProperties([
                        'encrypted_request' => $jsonRequest,
                        'encrypted_response' => $jsonResponse,
                    ])
                    ->event('Batch is created at edmingle')
                    ->log($description);
                return $response;
            } else {
                // Handle API failure, log the error, and store information about the failure.
                Log::error('API request failed: ' . json_encode($response));
                // save api response and request in Activity Log Table
                // convert in to json formate  the request and response data
                $jsonRequest = json_encode($data);
                $jsonResponse = json_encode($response);

                $actionBy = auth()->user();
                $description = 'if batch is not exist at edmingle side then create batch at edmingle side api is failed';
                activity()
                    ->on($enrollment)
                    ->by($actionBy)
                    ->withProperties([
                        'encrypted_request' => $jsonRequest,
                        'encrypted_response' => $jsonResponse,
                    ])
                    ->event('Batch creation api failed')
                    ->log($description);
                // Return a custom error response.
                return $response;
            }
        } catch (\Exception $e) {
            log::error('An error occurred: ' . $e->getMessage());

            // Return a custom error response.
            return ['status' => 'error', 'message' => 'An error occurred'];
        }
    }


    // method to add mapping of endmingle  batch id with  assignment batch id
    public function edmingleBatchMapping($request, $edmingleBatchId, $enrollment, $migrate = null)
    {
        try {

            $edmingleBatchTableId = EdmingleBatch::create([
                'batch_id' => $request['batch_id'],
                'course_id' => $enrollment->course_id,
                'edmingle_batch_id' => $edmingleBatchId,
                'tutor_id' => $request['tutor_id'],
                'tutor_name' => $request['tutor_name'],
                'created_by' => $request['added_by'],
                'edmingle_batch_name' => $request['edmingle_batch_name']
            ]);

            if ($migrate) {
                Enrollment::where('id', $enrollment->id)->update([
                    'edmingle_batch_id' => $edmingleBatchTableId->id
                ]);
            } else {

                foreach ($request['enrollment_ids'] as $enrollmentid) {
                    $dbEnrollment = $this->enrollmentRepo->findById($enrollmentid);
                    if ($dbEnrollment->course_id == $enrollment->course_id) {
                        Enrollment::where('id', $dbEnrollment->id)->update([
                            'edmingle_batch_id' => $edmingleBatchTableId->id
                        ]);
                    }
                }
            }

            $this->assignStudentToEdmingleBatch($request, $edmingleBatchId, $enrollment, $migrate);
        } catch (Exception $e) {
            log::info($e->getMessage());
        }
    }

    public function batchMapping($request, $edmingleBatchId, $enrollment)
    {
        try {

            $edmingleBatchTableId = EdmingleBatch::create([
                'batch_id' => $request['batch_id'],
                'course_id' => $enrollment->course_id,
                'edmingle_batch_id' => $edmingleBatchId,
                'tutor_id' => $request['tutor_id'],
                'tutor_name' => $request['tutor_name'],
                'created_by' => $request['created_by'],
                'edmingle_batch_name' => $request['edmingle_batch_name']
            ]);


            Enrollment::where('id', $enrollment->id)->update([
                'edmingle_batch_id' => $edmingleBatchTableId->id
            ]);




            $this->studentToEdmingleBatch($request, $edmingleBatchId, $enrollment);
        } catch (Exception $e) {
            log::info($e->getMessage());
        }
    }

    public function assignStudentToEdmingleBatch($request, $edmingleBatchId, $enrollment, $migrate = null, $studentId = null)
    {

        $url = env('EDMINGLE_API_ENDPOINT') . 'students/batches/add';

        // get students ids from enrollments
        $studentIds = [];
        if ($studentId) {
            $studentIds[] = $studentId;
        } else {
            if ($migrate) {
                $student = Student::find($enrollment->student_id);
                $stuLmsId = $student->lms_id;
                $studentIds[] = $stuLmsId;
            } else {
                foreach ($request['enrollment_ids'] as $enrollmentid) {
                    $dbEnrollment = $this->enrollmentRepo->findById($enrollmentid);
                    if ($dbEnrollment->course_id == $enrollment->course_id) {
                        $student = Student::find($dbEnrollment->student_id);
                        $studentIds[] = $student->lms_id;
                    }
                }
                // $student = Student::find($enrollment->student_id);
                // $studentIds[] = $student->lms_id;
            }
        }
        $classIds[] = $edmingleBatchId;
        $data = [
            'student_ids' => $studentIds,
            'class_ids' => $classIds,
            "force_add" => true,
        ];
        $headers = [
            'apikey' => config('app.EDMINGLE_APIKEY') ?? $this->apiKey,
            'ORGID' => config('app.EDMINGLE_ORGID') ?? 792,
            $this->contentType,
        ];

        // add withOptions method to disable SSL certificate verification
        $response = Http::withOptions([
            'verify' => false,
            'allow_redirects' => true
        ])
            ->withHeaders($headers)
            ->asForm()
            ->post($url, ["JSONString" => json_encode($data)]);

        $response = json_decode($response, true);
        if (!is_null($response) && array_key_exists('code', $response) && $response['code'] === 200) {

            // save api response and request in Activity Log Table
            // cnvert in to json formate  the request and response data
            $jsonRequest = json_encode($data);
            $jsonResponse = json_encode($response);

            $actionBy = auth()->user();
            $description = 'when any batch is created or any enrollment activated add student to batch at edmingle';
            activity()
                // ->on($enrollment)
                ->by($actionBy)
                ->withProperties([
                    'encrypted_request' => $jsonRequest,
                    'encrypted_response' => $jsonResponse,
                ])
                ->event('Student is Added to Edmingle Batch')
                ->log($description);
            return ['status' => 'success'];
        } else {
            // Handle API failure, log the error, and store information about the failure.
            Log::error('API request failed: ' . json_encode($response));

            // save api response and request in Activity Log Table
            // convert in to json formate  the request and response data
            $jsonRequest = json_encode($data);
            $jsonResponse = json_encode($response);

            $actionBy = auth()->user();
            $description = 'when any batch is created or any enrollment activated add student to batch at edmingle side api is failed';
            activity()
                // ->on($enrollment)
                ->by($actionBy)
                ->withProperties([
                    'encrypted_request' => $jsonRequest,
                    'encrypted_response' => $jsonResponse,
                ])
                ->event('Studnet Added Api Failed')
                ->log($description);
            // Return a custom error response.
            return ['status' => 'error', 'message' => 'Student  is not added to batch at edmingle'];
        }
    }

    public function studentToEdmingleBatch($request, $edmingleBatchId, $enrollment)
    {

        $url = env('EDMINGLE_API_ENDPOINT') . 'students/batches/add';

        // get students ids from enrollments

        $student = Student::find($enrollment->student_id);
        $stuLmsId = $student->lms_id;
        $studentIds[] = $stuLmsId;


        $classIds[] = $edmingleBatchId;
        $data = [
            'student_ids' => $studentIds,
            'class_ids' => $classIds,
            "force_add" => true,
        ];
        $headers = [
            'apikey' => config('app.EDMINGLE_APIKEY') ?? $this->apiKey,
            'ORGID' => config('app.EDMINGLE_ORGID') ?? 792,
            $this->contentType,
        ];
        // Convert the data array to a JSON string
        // return $data;

        // add withOptions method to disable SSL certificate verification
        $response = Http::withOptions([
            'verify' => false,
            'allow_redirects' => true
        ])
            ->withHeaders($headers)
            ->asForm()
            ->post($url, ["JSONString" => json_encode($data)]);

        $response = json_decode($response, true);
        if ($response['code'] === 200) {
            // return response()->json(["message" => "Students added successfully", "response" => $response->json()]);

            // save api response and request in Activity Log Table
            // convert in to json formate  the request and response data
            $jsonRequest = json_encode($data);
            $jsonResponse = json_encode($response);

            $actionBy = auth()->user();
            $description = 'when any batch is created or any enrollment activated add student to batch at edmingle';
            activity()
                // ->on($enrollment)
                ->by($actionBy)
                ->withProperties([
                    'encrypted_request' => $jsonRequest,
                    'encrypted_response' => $jsonResponse,
                ])
                ->event('Student is Added to Edmingle Batch')
                ->log($description);
            return ['status' => 'success'];
        } else {
            // Handle API failure, log the error, and store information about the failure.
            Log::error('API request failed: ' . json_encode($response));

            // save api response and request in Activity Log Table
            // convert in to json formate  the request and response data
            $jsonRequest = json_encode($data);
            $jsonResponse = json_encode($response);

            $actionBy = auth()->user();
            $description = 'when any batch is created or any enrollment activated add student to batch at edmingle side api is failed';
            activity()
                // ->on($enrollment)
                ->by($actionBy)
                ->withProperties([
                    'encrypted_request' => $jsonRequest,
                    'encrypted_response' => $jsonResponse,
                ])
                ->event('Studnet Added Api Failed')
                ->log($description);
            // Return a custom error response.
            return ['status' => 'error', 'message' => 'Student  is not added to batch at edmingle'];
        }
    }

    // This method is use to remove student from batch on edmingle side
    public function removeStudentToEdmingleBatch($edmingleBatchId, $studentId)
    {

        $url = env('EDMINGLE_API_ENDPOINT') . 'masterbatch/classstudents/' . $studentId . '/remove';
        $apiKey = config('app.EDMINGLE_APIKEY') ?? $this->apiKey;
        $orgId = config('app.EDMINGLE_ORGID') ?? 792;
        $classId = $edmingleBatchId;

        try {
            $formData = [
                'JSONString' => json_encode(['class_id' => $classId]),
            ];

            // add withOptions method to disable SSL certificate verification
            $response = Http::withOptions([
                'verify' => false,
                'allow_redirects' => true
            ])
                ->withHeaders([
                    'apikey' => $apiKey,
                    'ORGID' => $orgId,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ])->asForm()->post($url, $formData);

            $response = json_decode($response, true);
            if ($response['code'] === 200) {
                // return response()->json(["message" => "Students removed successfully", "response" => json_encode($response)]);

                // save api response and request in Activity Log Table
                // convert in to json formate  the request and response data
                $jsonRequest = json_encode(['class_id' => $classId, 'student_id' => $studentId]);
                $jsonResponse = json_encode($response);

                $actionBy = auth()->user();
                $description = 'when any enrollment deactivated or student are deactivaed  removed student from batch at edmingle side';
                activity()
                    // ->on($enrollment)
                    ->by($actionBy)
                    ->withProperties([
                        'encrypted_request' => $jsonRequest,
                        'encrypted_response' => $jsonResponse,
                    ])
                    ->event('Student is removed from Edmingle Batch')
                    ->log($description);
                return ['status' => 'success'];
            } else {
                // Handle API failure, log the error, and store information about the failure.
                // save api response and request in Activity Log Table
                // convert in to json formate  the request and response data
                $jsonRequest = json_encode(['class_id' => $classId]);
                $jsonResponse = json_encode($response);
                $actionBy = auth()->user();
                $description = 'when any enrollment deactivated or student are deactivaed  removed student from batch at edmingle side api failed';
                activity()
                    // ->on($enrollment)
                    ->by($actionBy)
                    ->withProperties([
                        'encrypted_request' => $jsonRequest,
                        'encrypted_response' => $jsonResponse,
                    ])
                    ->event('Stuent revoked Api failed')
                    ->log($description);
                // Return a custom error response.
                return ['status' => 'error', 'message' => 'Student  is not removed from batch at edmingle'];
            }
        } catch (\Exception $e) {
            // Handle exceptions, e.g., connection error
            return response()->json(['error' => $e->getMessage()]);
        }
    }

    // this method will return tutors data
    public function getTutors(Request $request)
    {

        try {
            $search = $request['search']; // Get the value of 'search' from the request, or use an empty string if it's not provided.
            if (!empty($search)) {
                // add withOptions method to disable SSL certificate verification
                $response = Http::withOptions([
                    'verify' => false,
                    'allow_redirects' => true
                ])
                    ->withHeaders([
                        'apikey' => config('app.EDMINGLE_APIKEY') ?? $this->apiKey,
                        'ORGID' => config('app.EDMINGLE_ORGID') ?? 792,
                    ])->get(env('EDMINGLE_API_ENDPOINT') . 'organization/tutors', [
                        'organization_id' => config('app.EDMINGLE_ORGID') ?? 792,
                        'search' => $search,
                        'is_archived' => '0',
                    ]);
            } else {
                // add withOptions method to disable SSL certificate verification
                $response = Http::withOptions([
                    'verify' => false,
                    'allow_redirects' => true
                ])
                    ->withHeaders([
                        'apikey' => config('app.EDMINGLE_APIKEY') ?? $this->apiKey,
                        'ORGID' => config('app.EDMINGLE_ORGID') ?? 792,
                    ])->get(env('EDMINGLE_API_ENDPOINT') . 'organization/tutors', [
                        'organization_id' => config('app.EDMINGLE_ORGID') ?? 792,
                        // 'search' => $a,
                        'is_archived' => '0',
                    ]);
            }

            if ($response->successful()) {
                $responseData = $response->json();

                // Check if the 'tutors' key exists and is not null
                if (isset($responseData['tutors']) && $responseData['tutors'] !== null) {
                    $tutors = $responseData['tutors'];
                    return response()->json(['data' => $tutors], 200);
                } else {
                    return response()->json(['error' => 'No tutors found'], 404);
                }
            } else {
                return response()->json(['error' => 'API request failed'], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function compareBatch(Request $request)
    {
        $validated = $request->validate([
            'batch_title' => 'required',
            'course_id' => 'required|exists:courses,id|integer',
        ]);
        $batchName = $validated['batch_title'];
        $courseId = $validated['course_id'];
        $batch = CourseBatch::where('batch_date', $batchName)->first();
        // return $batch;

        if ($batch) {
            $data  = [
                'start_date' => $batch?->start_date,
                'date_of_compilation' => $batch?->date_of_compilation
            ];
            $emingleBatch = EdmingleBatch::where('batch_id', $batch->id)
                ->where('course_id', $courseId)
                ->first();
            // return $emingleBatch;
            if ($emingleBatch) {
                return response()->json(['status' => 1, 'data' => $data], 200);
            } else {
                return response()->json(['status' => 2, 'data' => $data], 200);
            }
        } else {
            return response()->json(['status' => 3], 200);
        }
    }

    public function firstAssignmentLogForBatchMigration($oldEnrollmentId, $newEnrollmentId)
    {

        $oldEnrollmentExist = FirstAssignmentSendLog::where('enrollment_id', $oldEnrollmentId)->first();
        if ($oldEnrollmentExist) {
            FirstAssignmentSendLog::where('enrollment_id', $oldEnrollmentId)
                ->update([
                    'enrollment_id' => $newEnrollmentId
                ]);
        } else {

            $alternativeSubjectiveAssignment = StudentAssignment::with(['assignment' => function ($query) {
                $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
            }])
                ->whereHas('assignment', function ($query) {
                    $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
                })
                ->where('enrollment_id', $newEnrollmentId)
                ->orderBy('id', 'asc')
                ->first();


            if ($alternativeSubjectiveAssignment) {
                $enrollment = Enrollment::find($newEnrollmentId);

                $fasl = new FirstAssignmentSendLog();
                $fasl->enrollment_id = $enrollment->id;
                $fasl->assignment_id = $alternativeSubjectiveAssignment->id;
                $fasl->course_id = $enrollment->course_id;
                $fasl->batch_id = $enrollment->batch_id;
                $fasl->first_assignment_send_at = date(
                    'Y-m-d',
                    strtotime($alternativeSubjectiveAssignment->created_at)
                );
                $fasl->status =
                    FirstAssignmentSendLog::status_1;
                $fasl->save();
            }
        }
    }

    /**
     * @param Course $course
     * @return jsonResponse
     * This function is used to get dahboad journey steps based on course, bootcamp, package  to save
     *  in enrollemt as json
     */
    public function makeDashboardJourneySteps($request)
    {
        // return $request;

        $type = '';
        $dashboardJourneyStep = null;
        $categoryId = '';
        if (!is_null($request['bootcamp_id'])) {
            $dashboardJourneyStep = $this->getBootcampSteps($request['bootcamp_id']);
            // $type = 'bootcamp';
        } elseif (!is_null($request['package_id'])) {
            $dashboardJourneyStep = $this->getPackageSteps($request['package_id']);
            // $type = 'package';
        } else {
            $dashboardJourneyStep = $this->getCourseSteps($request['course_id']);
            // $course = Course::findorFail($request['course_id']);
            // if($course->course_category_id){
            // $categoryId = $course->course_category_id;
            // }
            // $type = 'course';
        }
        $formattedJourneySteps = collect();

                // Iterate over all journey steps and ensure proper ordering
                $mainSteps = $dashboardJourneyStep->where('parent_id', null)->sortBy('sequence_id');
                foreach ($mainSteps as $mainStep) {
                // Add the main step
                $formattedJourneySteps->push($mainStep);

                // Find and add substeps immediately after the main step
                $subSteps = $dashboardJourneyStep->where('parent_id', $mainStep->id)->sortBy('sequence_id');
                foreach ($subSteps as $subStep) {
                    $formattedJourneySteps->push($subStep);
                }
                }
        return $formattedJourneySteps;
        
    }

    public function getCourseSteps($courseId)
    {
        $course = Course::with('category')->findOrFail($courseId);
        $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
        // where('status', StudentDashboardJourneyStep::ACTIVE)
            ->where('stepable_id', $courseId)
            ->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
            ->where('is_for_new', 1)
            ->where('is_hide_for_new', 1)
            ->orderBy('sequence_id')
            ->get();

        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_CATEGORY)
                ->where('stepable_id', $course->course_category_id)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->get();
        }

        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                ->whereNull('stepable_id')
                ->where('is_hide_for_new', 1)
                ->where('is_for_new', 1)
                ->get();
        }

        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_ALL)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->get();
        }

        // $dashboardJourneyStep = StudentDashboardJourneyStep::where(function ($query) use ($courseId, $course) {
        //     $query->where('status', StudentDashboardJourneyStep::ACTIVE)
        //         ->where('is_published', 1)
        //         ->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
        //         ->where(function ($query) use ($courseId, $course) {
        //             $query->where('stepable_id', $courseId)
        //                 ->orWhere('stepable_id', $course->course_category_id)
        //                 ->orWhereNull('stepable_id');
        //         });
        // })->get();

        // if ($dashboardJourneyStep->isEmpty()) {
        //     $dashboardJourneyStep = StudentDashboardJourneyStep::where('status', StudentDashboardJourneyStep::ACTIVE)
        //         ->where('is_published', 1)
        //         ->where('type', StudentDashboardJourneyStep::TYPE_ALL)
        //         ->get();
        // }
        return $dashboardJourneyStep;
    }

    public function getBootcampSteps($bootcampId)
    {
        $dashboardJourneyStep = StudentDashboardJourneyStep::where(function ($query) use ($bootcampId) {
            $query->where('is_published', 1)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                ->where(function ($query) use ($bootcampId) {
                    $query->where('stepable_id', $bootcampId);
                });
        })->get();

        // if steps are not found for particular bootcamp then get all steps for all bootcamps
        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                ->get();
        }
        
        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
            ->where('is_for_new', 1)
            ->where('is_hide_for_new', 1)
            ->where('type', StudentDashboardJourneyStep::TYPE_ALL)
            ->get();
        }

        return $dashboardJourneyStep;
    }

    public function getPackageSteps($packageId)
    {
        $dashboardJourneyStep = StudentDashboardJourneyStep::where(function ($query) use ($packageId) {
            $query->where('is_published', 1)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                ->where(function ($query) use ($packageId) {
                    $query->where('stepable_id', $packageId);
                });
        })->get();

        // if steps are not found for particular package then get all steps for all packages
        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('is_for_new', 1)
                ->where('is_hide_for_new', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                ->get();
        }

        if ($dashboardJourneyStep->isEmpty()) {
            $dashboardJourneyStep = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('is_hide_for_new', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_ALL)
                ->get();
        }

        return $dashboardJourneyStep;
    }
    public function multipleMigrateBatch(
        Request $request
    ): JsonResponse {

        try {
            $request->request->add(['added_by' => auth()->user()->id]);
            if ($request['status'] == 3) {
                $newBatch = CourseBatch::create([
                    'batch_date' => $request['batch_title'],
                    'status' => CourseBatch::STATUS_ACTIVE,
                    'start_date' => $request['start_date'] ?? null,
                    'date_of_compilation' => $request['date_of_compilation'] ?? null,
                    'added_by' => $request['added_by']
                ]);
                $request->request->add(['batch_id' => $newBatch->id]);
            } else {
                $batchId = CourseBatch::where('batch_date', $request['batch_title'])->first();
                $request->request->add(['batch_id' => $batchId->id]);
            }

            $enrollmentIds = $request->enrollment_ids;
            $validated = $request->validate(['batch_id' => 'required|exists:course_batches,id|integer']);
           
            MultipleEnrollmentBatchMigration::dispatch(
                $request->all(),
                $enrollmentIds,
                $this->enrollmentRepo,
                $validated
            );
            DB::commit();

            return apiResponse('', 'Batch migrated successfully');
        } catch (QueryException $e) {
            if ($e->errorInfo[1] === 1062) {
                return $this->apiResponse(
                    [],
                    'Batch is already exist in Database',
                    400
                );
            }
        }
    }

    /**
     * @param $dbEnrollment
     * This method is used to update student data in revenue project
     */
    public function updateDateForRevenue($dbEnrollment, $batchDate, $batchId)
    {
        try {
            $apiUrl = config('app.REVENUE_API_GATEWAY') . '/student/batch/assign';
            $params = [
                'order_id' => $dbEnrollment->ls_order_id,
                'batch_id' =>  $batchId,
                'batch_name' => $batchDate,
                'student_email' => $dbEnrollment->student->email,
                'brand_id' => 1,
            ];

            Http::post($apiUrl, $params);
        } catch (\Exception $e) {

            Log::error($e->getMessage());
        }
    }


    public function oldBatchAssignemnts($dbEnrollment, $request, $newEnrollmentId = null, $batchMigrate = null)
    {

        try {
            $userId = auth()->user()->id ?? 1;
            $request->request->add(['course_id' => $dbEnrollment->course_id]);
            $student = Student::find($dbEnrollment->student_id);
            $studentEmail = $student ? $student->email : null;
            if ($batchMigrate == 1) {
                BatchsAssignmentsJob::dispatch($request?->all(), $newEnrollmentId, $userId, $studentEmail)->onQueue('default_medium');
            } elseif ($dbEnrollment->package_id) {
                BatchsAssignmentsJob::dispatch($request?->all(), $newEnrollmentId, $userId, $studentEmail)->onQueue('default_medium');
            } else {
                BatchsAssignmentsJob::dispatch($request?->all(), $dbEnrollment->id, $userId, $studentEmail)->onQueue('default_medium');
            }

            // add activity log
            $this->addActivityLog($dbEnrollment, true);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }
    }

    public function addActivityLog($dbEnrollment, $siftBatch = null)
    {
        try {

            if ($siftBatch) {
                $description = 'Batch Added Successfully with all assignments in this batch added to this student';
            } else {
                $description = 'Batch Added Successfully';
            }

            Activity::create([
                'log_name' => 'Batch Added',
                'description' => $description,
                'subject_type' => Enrollment::class,
                'event' =>  'Batch is added ',
                'subject_id' => $dbEnrollment->id,
                'causer_type' => null,
                'causer_id' =>  auth()->user()->id,
                'properties' => null,
            ]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }
    }

    public function createNewBatch($request)
    {
        try {
            $newBatch = CourseBatch::create([
                'batch_date' => $request['batch_title'],
                'status' => CourseBatch::STATUS_ACTIVE,
                'start_date' => $request['start_date'] ?? null,
                'date_of_compilation' => $request['date_of_compilation'] ?? null,
                'added_by' => $request['added_by']
            ]);

            return $newBatch;
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }
    }

    public function batchMigrationLog($secondLatestEnrollment, $newEnrollment, $request)
    {
        try {
            // Retrieve the batch date
            $old_batch_date = CourseBatch::where('id', $secondLatestEnrollment->batch_id)->value('batch_date');

            $new_batch_date = CourseBatch::where('id', $newEnrollment->batch_id)->value('batch_date');


            // Create the activity log
            // Common activity creation for batch migration
            Activity::create([
                'log_name' => 'Batch Migrated to ' . $new_batch_date,
                'description' => 'The batch migration to the ' . $new_batch_date . ' batch',
                'subject_type' => Enrollment::class,
                'event' => 'Batch is migrated to other Batch',
                'subject_id' => $secondLatestEnrollment->id,
                'causer_id' => auth()->user()->id,
            ]);

            // Determine the description based on conditions
            if ($request->shift_batch == 1 && $request->shift_assignment == 0) {
                $description = 'Batch migration successfull from the ' . $old_batch_date . ' batch, with all assignments in this batch assigned to this student';
            } elseif ($request->shift_batch == 0 && $request->shift_assignment == 1) {
                $description = 'Batch migration from the ' . $old_batch_date . ' batch completed successfully, All assignments from previous batches have been assigned to this student';
            } else {
                $description = 'Batch migration from the ' . $old_batch_date . ' batch completed successfully';
            }

            // Create activity for batch migration with dynamic description
            Activity::create([
                'log_name' => 'Batch Migration',
                'description' => $description,
                'subject_type' => Enrollment::class,
                'event' => 'Batch is migrated',
                'subject_id' => $newEnrollment->id,
                'causer_type' => null,
                'causer_id' =>  auth()->user()->id,
                'properties' => null, // You can modify this if needed
            ]);
        } catch (\Exception $e) {

            Log::error($e->getMessage());
        }
    }


    public function fetchNewBatchAssignemnts($enrollment, $bootcampEnrollmentId, $request)
    {
        $updateData = [];
        try {
            $updateData = ['enrollment_id' => $bootcampEnrollmentId];

            if ($request->has('submission_last_date')) {
                $updateData['submission_last_date'] = $request->submission_last_date;
            }
            StudentAssignment::where('enrollment_id', $enrollment->id)
                ->update($updateData);
        } catch (\Exception $e) {

            Log::error($e->getMessage());
        }
    }

    public function triggerCourseEnrollmentEvent($student, $courseEnrollment, $event,$request)
    {
        $enrollmentData = Enrollment::with('course', 'batch')->find($courseEnrollment->id);
        $assignmentTextBatchAdd = ($event == 'Course.Enrollment.AP' && $request->shift_assignments == 'true') 
    ? ' With this batch`s all assignments are assigned to you.' 
    : '';
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => 'Student is enrolled in course',
            'actionDescription' => $event == 'Course.Enrollment.AP'
            ? 'Student has enrolled in "' . $enrollmentData->course->course_name . '" with Batch"' . $enrollmentData->batch->batch_date . '" on assignment portal manually by "' . auth()->user()->full_name. '"'.$assignmentTextBatchAdd
            : 'Student has purchased course from lawsikho, with course name : "' . $enrollmentData->course->course_name.'"',
            'student' => $student,
            'enrollmentId' => $courseEnrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "course_name" => $enrollmentData->course->course_name
            ]

        ]));
    }
    public function triggerPackageEnrollmentEvent($request,$enrollment,$event)
    {
        // dd($packageCourses);
        $packageName = Package::where('id',$request->package_id)->pluck('name')->implode(', ');
        // dd($packageName);
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => 'Student is enrolled in package',
            'actionDescription' => "Package purchased from Lawsikho with package name : " . $packageName,
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "package_name" => $packageName
            ]
        ]));
    }

    public function triggerBootcampEnrollmentEvent($student, $courseEnrollment, $event, $bootcampName = null, $writtenCourseEnrollment = null)
    {
        $enrollmentId = null;
        if($event == 'Bootcamp.Enrollment.AP'){
            $bootcampName = $bootcampName;
        }else{
        $bootcampName = $courseEnrollment->bootcamp_name;
        $enrollmentId = $courseEnrollment->id;
        }
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => 'Student is enrolled in bootcamp',
            'actionDescription' => $event == 'Bootcamp.Enrollment.AP'
            ? 'Student has enrolled in bootcamp enrollment on assignment portal manually by "' . auth()->user()->full_name .'" with bootcamp : "' . $bootcampName . '"'
            : 'Student has purchased bootcamp from lawsikho with bootcamp : "' . $bootcampName . '"',
            'student' => $student,
            'enrollmentId' => $enrollmentId ?? null,
            'timestamp' => now(),
            'display_json' => [
                "bootcamp_name" => $bootcampName
            ]
        ]));

    }

    public function triggerEventForBatch($enrollment, $event, $oldEnrollment = null, $comment,$request)
    {
        $enrollmentData = Enrollment::with('batch','course', 'student')->find($enrollment->id);
        if($oldEnrollment){
            $oldBatch = CourseBatch::where('id', $oldEnrollment->batch_id)->value('batch_date');
        }
        $assignmentTextBatchAdd = ($event == 'Batch.Add' && $request->shift_batch == 'true') 
    ? ' With this batch`s all assignments are assigned to you.' 
    : '';

$assignmentTextBatchMigrate = ($event != 'Batch.Add') 
    ? ($request->shift_assignment == 1
        ?' All the assignments of previous batch is assigned to you.' 
        : ' All the assignments of this batch is assigned to you.' )
    : '';

$actionDescription = $event == 'Batch.Add'
    ? 'Student is assigned in new batch: "' . $enrollmentData->batch->batch_date . '" for Course "' . $enrollmentData->course->course_name . '" by "' . auth()->user()->full_name . '" (' . auth()->user()->email . ').' . $assignmentTextBatchAdd
    : 'Student is migrated from: "' . $oldBatch . '" to "' . $enrollmentData->batch->batch_date . '" for Course "' . $enrollmentData->course->course_name . '" by "' . auth()->user()->full_name . '" (' . auth()->user()->email . ').' . $assignmentTextBatchMigrate;

    


        event(new WebhookTriggered($event, [
            'type' => 'ap_batch',
            'actionType' => $event == 'Batch.Add'
            ? 'Batch Allocated'
            : 'Batch Migrated',
            'actionDescription' => $actionDescription,
            'student' => $enrollmentData->student,
            'enrollmentId' => $enrollment->id,
            'display_json' => [
               "comment" => $comment,
               "description" => $actionDescription,
               "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
               "commented_at" => now()
            ]
        ]));
    }

    public function triggerEventForPackage($enrollment, $event)
    {
        $enrollmentData = Enrollment::with('package','student')->find($enrollment->id);
         
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => 'You are enrolled in package',
            'actionDescription' => 'You are assigned in package : "' . $enrollmentData->package->name . '"',
            'student' => $enrollmentData->student,
            'enrollmentId' => $enrollment->id,
            'display_json' => [
                "package_name" => $enrollmentData->package->name
            ]
        ]));
    }


    public function triggerEnrollmentCertifyEvent($enrollmentIds, $event)
    {
        if(count($enrollmentIds) == 1){
            $enrollment = Enrollment::with('student')->find($enrollmentIds[0]);

            event (new WebhookTriggered($event, [
                'type' => 'ap_enrollment',
                'actionType' => 'Your enrollment is certified',
                'actionDescription' => 'Your enrollment is certified by "' . auth()->user()->full_name . '"(' . auth()->user()->email . ')',
                'student' => $enrollment->student,
                'enrollmentId' => $enrollment->id,
                'display_json' => [
                    "enrollment_id" => $enrollment->id,
                    "certified_by" => auth()->user()->full_name
                ]
            ]));
        }
    }
    public function triggerCourseMigrateEvent($validated,$enrollment,$newEnrollment,$event)
    {
        // dd($enrollment->course_id);
        $courseName = Course::where('id',$validated['course_id'])->pluck('course_name')->implode(', ');
        $oldCourseName = Course::where('id',$enrollment->course_id)->pluck('course_name')->implode(', ');
        // dd($courseName);
        event(new WebhookTriggered($event, [
            'type' => 'ap_course_migrate',
            'actionType' => 'Course Migrated',
            'actionDescription' => 'Course migrated in Lawsikho Assignment Portal from Course  : "' . $oldCourseName . '" to "' . $courseName . '"  " by "' . auth()->user()->full_name . '"(' . auth()->user()->email . ')',
            'student' => $newEnrollment->student,
            'enrollmentId' => $newEnrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "old_course_name" => $oldCourseName,
                "new_course_name" => $courseName,
                "comment" => $validated['comment'],
                "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
                "commented_at" => now()
            ]
        ]));
    }

    public function triggerEnrollmentUpdateEvent($status,$comment,$enrollment,$event)
    {
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => 'Enrollment Status Changed',
            'actionDescription' => 'Enrollment status is changed to : "' . (($status == 1) ? 'Active' : 'Inactive') . '" By "'.auth()->user()->full_name.'"',
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "enrollment_id" => $enrollment->id,
                "status" => ($status == 1) ? 'Active' : 'Inactive',
                "comment" => $comment ?? null,
                "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
                "commented_at" => now()
            ]
        ]));
    }
}
