<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;
use Modules\Student\Entities\Student;
use Modules\Student\Jobs\SendStudentSubscriberTokenToFCM;
use Modules\Student\Jobs\SendStudentSubscriberTokenToScheduleApp;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentFrontendEnrollment\Emails\CertificateGenerate;
use Modules\StudentFrontendEnrollment\Emails\CertificateGenerateAdmin;
use Modules\StudentFrontendEnrollment\Http\Resources\BootcampEnrollmentsResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentBootcampResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentPackagesResource;
use Modules\StudentFrontendEnrollment\Http\Resources\PackageEnrollmentsResource;
use Modules\StudentFrontendEnrollment\Http\Traits\CourseAssignmentTrait;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;
use Modules\Webhook\Events\WebhookTriggered;

class StudentFrontendEnrollmentController extends Controller
{
    use CourseAssignmentTrait;
    use kanboardTrait, ProjectTaskTrait;

    /**
     * @return JsonResponse
     */
    public function enrollmentPackageNames(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::PACKAGE_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->orWhereRelation(
                            'package',
                            'id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->select(['id', 'package_id'])
            ->with([
                'package' => function ($query) {
                    $query->select(['id', 'name'])->withCount('courses');
                }
            ])
            ->groupBy(['package_id']);

        return response()->json([
            'status' => 'success',
            'data' => EnrollmentPackagesResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->toBase()->getCountForPagination(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows
            ]
        ]);
    }

    /**
     * @param Package $package
     * @return JsonResponse
     */
    public function packageEnrollments(Package $package): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('status', '=', Enrollment::ACTIVE)
            ->where('package_id', '=', $package->id)
            ->with(['course', 'batch'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->when(
                !is_null(request('batchAccess')) &&
                    request('batchAccess') === 'Y',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query->whereNotNull(['batch_id']);
                })
            )
            ->when(
                !is_null(request('batchAccess')) &&
                    request('batchAccess') === 'N',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query->whereNull(['batch_id']);
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'enrollment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'course',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );

        return response()->json([
            'status' => 'success',
            'data' => PackageEnrollmentsResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->toBase()->getCountForPagination(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows,
                'packageName' => $package->name
            ]
        ]);
    }

    /**
     * @param int $bootcampId
     * @return JsonResponse
     */
    public function bootcampEnrollments(int $bootcampId): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('status', '=', Enrollment::ACTIVE)
            ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
            ->where('bootcamp_id', '=', $bootcampId)
            ->with(['course', 'batch'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'enrollment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'bootcamp_id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );

        return response()->json([
            'status' => 'success',
            'data' => BootcampEnrollmentsResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->toBase()->getCountForPagination(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows,
                'bootcampName' => $query->first()->bootcamp_name ?? null
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function enrollmentBootcampNames(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->enrollments()
            ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'bootcamp_id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->select(['id', 'bootcamp_id', 'bootcamp_name', 'student_id'])
            ->groupBy(['bootcamp_id']);

        return response()->json([
            'status' => 'success',
            'data' => EnrollmentBootcampResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->get()->count(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows
            ]
        ]);
    }

    /**
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function enrollmentTasks(Enrollment $enrollment): JsonResponse
    {
        if ($enrollment->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }

        if (
            !is_null($enrollment->package_id) &&
            is_null($enrollment->batch_id)
        ) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'meta' => [
                    'course' => null,
                    'batch' => null,
                    'package' => null,
                    'project' => null,
                    'bootcamp' => null
                ]
            ]);
        }

        // $project = Project::query()
        //     ->where('course_id', $enrollment->course_id)
        //     ->where('batch_id', $enrollment->batch_id)
        //     ->first();

        // if (is_null($project)) {
        //     return response()->json([
        //         'status' => 'success',
        //         'data' => [],
        //         'meta' => [
        //             'course' => $enrollment->course?->course_name,
        //             'batch' => $enrollment->batch?->batch_date,
        //             'package' => $enrollment->package?->name,
        //             'project' => null,
        //             'bootcamp' => $enrollment->bootcamp_name
        //         ]
        //     ]);
        // }

        // try {
        //     $getAllTasksResponse = collect(
        //         $this->getAllTasks(
        //             $project->kan_project_id,
        //             'assignee:' .
        //                 auth('student')->user()->kanboard_id .
        //                 ' ' .
        //                 request('search') ??
        //                 ''
        //         )->json('result')
        //     );
        // } catch (RequestException $e) {
        //     return apiResponse(
        //         '',
        //         'kanboard getAllTasks api is not working',
        //         'error',
        //         500
        //     );
        // }
        // try {
        //     $getColumnsResponse = collect(
        //         $this->getColumns($project->kan_project_id)->json('result')
        //     );
        // } catch (RequestException $e) {
        //     return apiResponse(
        //         '',
        //         'kanboard getColumns api is not working',
        //         'error',
        //         500
        //     );
        // }
        $tasks = collect();

        // $getColumnsResponse->map(function ($column) use (
        //     $getAllTasksResponse,
        //     $tasks
        // ) {
        //     $filteredTasks = $getAllTasksResponse
        //         ->where('column_id', '=', $column['id'])
        //         ->values()
        //         ->all();
        //     $tasks->push([
        //         $column['title'] => [
        //             'id' => $column['id'],
        //             'tasks' => $filteredTasks
        //         ]
        //     ]);
        // });

        return response()->json([
            'status' => 'success',
            'data' => $tasks->all(),
            'meta' => [
                'course' => $enrollment->course?->course_name,
                'batch' => $enrollment->batch?->batch_date,
                'package' => $enrollment->package?->name,
                // 'project' => $project?->name,
                'bootcamp' => $enrollment->bootcamp_name
            ]
        ]);
    }

    /**
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function enrollmentRequestForCertificate(
        Enrollment $enrollment
    ): JsonResponse {
        if ($enrollment->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        // $user = auth()->user();
        $student=$enrollment->student;
         $enrollment->update(['request_for_certificate' => 1]);
         $this->triggerCertificateRequestEvent($enrollment, 'Certificate.Request.AP');
        activity()
        ->causedBy($student)
        ->performedOn($student)
        ->withProperties([
            'student_email' => $student->email,
            'student_id' => $student->id,
            // 'user_email' => $user->email,
            // 'user_id' => $user->id
        ])
        ->event('Student Requested for Certificate!')
        ->log(" Student Requested for Certificate {$student->email}");

        $course_name=$enrollment->course->course_name;
        $batch=$enrollment->batch?->batch_date;
        $email=$student->email;
        $phone=$student->phone;
        $country_code=$student->countryRelation?->phone_code;
        $phone_no=$country_code.$phone;
        $name=$student->full_name;
        Mail::to($enrollment->student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
            new CertificateGenerate($course_name)
        );
        Mail::to("support@lawsikho.in")->queue(new CertificateGenerateAdmin($course_name,$batch,$email,$phone_no,$name));
        
        return response()->json([
            'status' => 'success',
            'message' => 'Requested for certificate successfully'
        ]);
    }

    public function progress_status(Enrollment $enrollment)
    {
        if ($enrollment->student_id != auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where(
            'id',
            $enrollment->id
        )->first();
        $writing_course_enrollment = null;
        if ($bootcamp_enrollment->bootcamp_id != null) {
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                ->when(
                    $bootcamp_id,
                    fn(Builder $builder) => $builder->whereRelation(
                        'course',
                        fn(Builder $builder) => $builder->whereRelation(
                            'category',
                            'course_category_id',
                            8
                        )
                    )
                )
                ->where('student_id', $enrollment->student_id)
                ->where('bootcamp_id', $enrollment->bootcamp_id)
                ->first();
        }

        $pass_criteria = json_decode($enrollment->passing_criteria);
        if (isset($pass_criteria)) {
            if ($writing_course_enrollment != null) {
                $writing_pass_criteria = json_decode(
                    $writing_course_enrollment->passing_criteria
                );
                if (isset($writing_pass_criteria)) {
                    $min_subjective_percen =
                        $pass_criteria[0]->subjectivePassPercent;
                    $min_written_percen =
                        $writing_pass_criteria[0]->wittenPassPercent;
                    $totalExercise =
                        $pass_criteria[0]->totalExercise >= 0
                            ? $pass_criteria[0]->totalExercise
                            : '0';
                    $totalWrittenAssignment =
                        $writing_pass_criteria[0]->totalWrittenAssignment;
                    $minSubjectiveAssignment =
                        $pass_criteria[0]->minSubjectiveAssignment;
                } else {
                    $min_subjective_percen = null;
                    $min_written_percen = null;
                    $totalExercise = null;
                    $totalWrittenAssignment = null;
                    $minSubjectiveAssignment = null;
                }
            } else {
                $min_subjective_percen =
                    $pass_criteria[0]->subjectivePassPercent;
                $min_written_percen = $pass_criteria[0]->wittenPassPercent;
                $totalExercise =
                    $pass_criteria[0]->totalExercise >= 0
                        ? $pass_criteria[0]->totalExercise
                        : '0';
                $totalWrittenAssignment =
                    $pass_criteria[0]->totalWrittenAssignment;
                $minSubjectiveAssignment =
                    $pass_criteria[0]->minSubjectiveAssignment;
            }
        } else {
            $min_subjective_percen = null;
            $min_written_percen = null;
            $totalExercise = null;
            $totalWrittenAssignment = null;
            $minSubjectiveAssignment = null;
        }
        if ($writing_course_enrollment != null) {
            $pendingWrittenExercise = $this->pendingAssignments(
                $writing_course_enrollment->id,
                'written'
            );
        } else {
            $pendingWrittenExercise = $this->pendingAssignments(
                $enrollment->id,
                'written'
            );
        }
        $result = [
            // 'pendingSubjectiveExersise' =>
            //     $this->getTotalAssignment(
            //         $enrollment->id,
            //         'total_weekly_assignment'
            //     ) -
            //     $this->getTotalAssignment(
            //         $enrollment->id,
            //         'total_submitted_weekly_assignment'
            //     ),
            // 'pendingWrittenExersise' =>
            //     $this->getTotalAssignment(
            //         $enrollment->id,
            //         'total_writing_assignment'
            //     ) -
            //     $this->getTotalAssignment(
            //         $enrollment->id,
            //         'total_submitted_writing_assignment'
            //     ),
            'pendingSubjectiveExersise' => $this->pendingAssignments(
                $enrollment->id,
                'subjective'
            ),
            'pendingWrittenExersise' => $pendingWrittenExercise,
            // 'SubjectiveExersiseToPass' => $min_subjective_percen,
            // 'WrittenExersiseToPass' => $min_written_percen
            'SubjectiveExersiseToPass' => $this->completeAssignmentMarks(
                $totalExercise,
                $totalWrittenAssignment,
                $minSubjectiveAssignment,
                'subjective'
            ),
            'WrittenExersiseToPass' => $this->completeAssignmentMarks(
                $totalExercise,
                $totalWrittenAssignment,
                $minSubjectiveAssignment,
                'written'
            )
        ];

        return [
            'status' => 'success',
            'data' => $result
        ];
    }

    private function completeAssignmentMarks(
        $totalExercise,
        $totalWrittenAssignment,
        $minSubjectiveAssignment,
        $var
    ) {
        if ($var == 'subjective') {
            if ($minSubjectiveAssignment >= 0) {
                return $minSubjectiveAssignment;
            }
            return $totalExercise;
        }
        if ($var == 'written') {
            if ($totalWrittenAssignment) {
                return $totalWrittenAssignment;
            }
        }
    }

    private function pendingAssignments($id, $var)
    {
        if ($var == 'subjective') {
            return StudentAssignment::query()
                ->whereRelation(
                    'assignment',
                    fn(Builder $builder) => $builder->where(
                        'assignment_type',
                        Assignment::TYPE_SUBJECTIVE
                    )
                )
                ->where('enrollment_id', $id)
                ->where(function ($query) {
                    $query
                        ->where('status', StudentAssignment::STATUS_ACTIVE)
                        ->orWhere('status', StudentAssignment::STATUS_PENDING);
                })
                ->sum('number_of_exercises');
        }
        if ($var == 'written') {
            return StudentAssignment::query()
                ->whereRelation(
                    'assignment',
                    fn(Builder $builder) => $builder->where(
                        'assignment_type',
                        Assignment::TYPE_WRITTEN
                    )
                )
                ->where('enrollment_id', $id)
                ->where(function ($query) {
                    $query
                        ->where('status', StudentAssignment::STATUS_ACTIVE)
                        ->orWhere('status', StudentAssignment::STATUS_PENDING);
                })
                ->sum('number_of_exercises');
        }
    }

    private function getTotalAssignment($id, $var)
    {
        $data = app(StudentMyCoursesController::class)->exerciseCalculation(
            $id
        );

        if ($var == 'given_assignment') {
            return $data['given_assignment'];
        }

        if ($var == 'submit_assignment') {
            return $data['submit_assignment'];
        }

        if ($var == 'submit_percentage') {
            return $data['submit_percentage'];
        }

        if ($var == 'total_submitted_weekly_assignment') {
            return $data['total_submitted_weekly_assignment'];
        }

        if ($var == 'total_submitted_writing_assignment') {
            return $data['total_submitted_writing_assignment'];
        }

        if ($var == 'total_weekly_assignment') {
            return $data['total_weekly_assignment'];
        }

        if ($var == 'total_writing_assignment') {
            return $data['total_writing_assignment'];
        }
    }


    /**
     * Save a token for a student.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveStudentToken(Request $request)
    {
        // Validate incoming request
        $validated = $request->validate([
            'token' => 'required|string|max:255',
        ]);

        // Find the student
        $student = Student::findOrFail(auth('student')->user()->id);

        // Save the token using the polymorphic relationship
        $student->fcmTokens()->create([
            'token' => $validated['token'],
        ]);

        /** Sending data to FCM API Side */
        SendStudentSubscriberTokenToFCM::dispatch($student,$validated['token'],$request->all());



        /** Sending data to Schedule APP Side */
        SendStudentSubscriberTokenToScheduleApp::dispatch($student,$validated['token']);


        return response()->json([
            'message' => 'Student Token saved successfully.',
        ], 201);
    }

     /**
     * CampaignStat Update.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateCampaignStat(Request $request)
    {
        // Validate incoming request
        $validated = $request->validate([
            'id' => 'required|integer',
            'slug' => 'required|string',
        ]);

        $httpUrl = config('app.fcm_api_url') . '/v1/stat-count';

        $response = Http::withHeaders([
            'Content-Type' => 'application/json'
        ])->timeout(30)->post($httpUrl, [
            'id' => $validated['id'],
            'slug' => $validated['slug'],
        ]);

        // Check for successful response
        if ($response->successful()) {
            Log::info('Campaign stat updated successfully', [
                'campaign_id' => $validated['id'],
                'response' => $response->body()
            ]);
        } else {
            throw new \Exception('Campaign stat update FCM server returned error: ' . $response->status());
        }
        

        return response()->json([
            'message' => 'Student Campaign Stat updated successfully.',
        ], 201);
    }

    public function triggerCertificateRequestEvent($enrollment,$event)
    {
        // dd($enrollment->course_id);
        $courseId = $enrollment->course_id;
        
        $courseName = Course::where('id',$courseId)->pluck('course_name')->implode(' ',);
        // dd($courseName);
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => "Certificate Requested",
            'actionDescription' => "Student Requested Certificate for course  : " . $courseName,
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "course_name" => $courseName
            ]
        ]));
    }
}
