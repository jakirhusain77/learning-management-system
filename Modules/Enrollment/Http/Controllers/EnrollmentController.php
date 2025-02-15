<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Log;
use Maatwebsite\Excel\Excel;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Country\Entities\Country;
use Modules\Enrollment\Emails\EnrollmentCreated;
use Modules\Enrollment\Emails\EnrollmentUpdated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\BootcampResource;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Throwable;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Webhook\Events\WebhookTriggered;

class EnrollmentController extends Controller
{
    use EnrollmentTrait;
    use ActivityLog;

    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private StudentController $studentController,
        private StudentRepositoryInterface $studentRepository,
        private Excel $excel,
        private PackageCourseMappingRepositoryInterface $packageCourseMappingRepo,
        private TagRepositoryInterface $tagRepo
    ) {
    }

    /**
     * @return mixed
     */
    public function index(): mixed
    {
        $rows = (int) request('rows', 15);

        return EnrollmentResource::collection(
            $this->enrollmentRepo->allWithSearch(
                ['*'],
                [
                    'course' => fn ($query) => $query->select([
                        'course_name',
                        'id',
                        'course_type'
                    ]),
                    'referencePackage' => fn ($query) => $query->select([
                        'name',
                        'id'
                    ]),
                    'package' => fn ($query) => $query->select(['name', 'id']),
                    'batch' => fn ($query) => $query->select([
                        'batch_date',
                        'id'
                    ]),
                    'student' => fn ($query) => $query->select([
                        'full_name',
                        'email',
                        'phone',
                        'id',
                        'country_id'
                    ]),
                    'creator' => fn ($query) => $query->select([
                        'id',
                        'first_name',
                        'last_name'
                    ]),
                    'batchAssigner' => fn ($query) => $query->select([
                        'id',
                        'first_name',
                        'last_name'
                    ]),
                    'tags' => fn ($query) => $query->select(['id', 'name']),
                    'comments' => fn ($query) => $query
                        ->with([
                            'creator' => fn ($query) => $query->select([
                                'id',
                                'full_name'
                            ])
                        ])
                        ->select([
                            'id',
                            'comment',
                            'commentable_type',
                            'commentable_id',
                            'created_by',
                            'created_at',
                            'status'
                        ]),
                    'studentAssignments' => function ($query) {
                        $query->with([
                            'assignment:id,assignment_type',
                            'results' => function ($query) {
                                $query->with(['resultExerciseScores:id,result_id,obtain_marks'])
                                    ->select('id', 'assignment_id', 'student_id', 'latest', 'is_review_done');
                            }
                        ])->select(
                            'id',
                            'assignment_id',
                            'enrollment_id',
                            'number_of_exercises'
                        );
                    },
                    'edmingleBatch' => fn ($query) => $query->select(['id', 'edmingle_batch_name']),
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->enrollmentRepo->allWithTotalSearch(),
                'active' => $this->enrollmentRepo->allWithActiveSearch(),
                'deactive' => $this->enrollmentRepo->allWithDeactiveSearch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    public function search_bootcamp()
    {
        return BootcampResource::collection(
            $this->enrollmentRepo->searchBootcamp()
        )->additional([
            'meta' => [
                'total' => count($this->enrollmentRepo->searchBootcamp())
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchBootcampWithArray(): JsonResponse
    {
        return apiResponse($this->enrollmentRepo->searchBootcampWithArray());
    }

    /**
     * @return JsonResponse
     */
    public function searchEnrollmentsWithArray(): JsonResponse
    {
        return apiResponse($this->enrollmentRepo->searchEnrollmentsWithArray());
    }

    /**
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function show(Enrollment $enrollment): JsonResponse
    {
        return $this->apiResponse([
            'enrollment' => EnrollmentResource::make($enrollment)
        ]);
    }

    /**
     * @param StoreEnrollmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreEnrollmentRequest $request): mixed
    {
        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }

        if ($request['batch_status'] && $request['batch_status'] == 3) {
            $newBatch = CourseBatch::create([
                'batch_date' => $request['batch_title'],
                'status' => CourseBatch::STATUS_ACTIVE,
                'start_date' => $request['start_date'] ?? null,
                'date_of_compilation' => $request['date_of_compilation'] ?? null,
                'added_by' => $request['created_by']
            ]);
            $request->request->add(['batch_id' => $newBatch->id]);
        } else {
            $batchId = CourseBatch::where('batch_date', $request['batch_title'])->first();
            $request->request->add(['batch_id' => $batchId->id]);
        }
        // checking if the email exists in students table
        if (
            $student = $this->studentRepository->find(
                'email',
                $request['email']
            )
        ) {
            // check if same course, batch exist for same student
            $check = Enrollment::query()
                ->where('course_id', $request->course_id)
                ->where('batch_id', $request->batch_id)
                ->where('student_id', $student->id)
                ->first();
            if ($check) {
                return apiResponse(
                    '',
                    'This Student Is Already Enrolled with same batch for this course with active enrollment, Please try with another batch',
                    'error',
                    422
                );
            }

            // Check if multiple course ids are passed as array
            if (is_array($request->course_id)) {
                foreach ($request->course_id as $value) {
                    $request->request->add(['course_id' => $value]);
                    $enrollment = DB::transaction(function () use (
                        $student,
                        $request
                    ) {
                        // Attach Tags to Student model
                        $this->attachTags($request, $student);

                        $courseEnrollment = $this->createCourseEnrollment(
                            $request,
                            $student
                        );

                        // sending the mail
                        // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                            Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(
                            new EnrollmentCreated($courseEnrollment)
                        );

                        return $courseEnrollment;
                    });
                }
            } else {
                // single course id
                $enrollment = DB::transaction(function () use (
                    $student,
                    $request
                ) {
                    if (
                        isset($request->ls_order_id) &&
                        $request->ls_order_id != ''
                    ) {
                        $enrollment_with_order_id = Enrollment::where(
                            'ls_order_id',
                            $request->ls_order_id
                        )->first();
                        if ($enrollment_with_order_id) {
                            // update student id
                            $courseEnrollment = $this->updateStudentCourseEnrollment(
                                $enrollment_with_order_id,
                                $student,
                                $request
                            );

                            // sending the mail
                            // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                                new EnrollmentCreated($courseEnrollment)
                            );
                            return $courseEnrollment;
                        } else {
                            // Attach Tags to Student model
                            $this->attachTags($request, $student);

                            $courseEnrollment = $this->createCourseEnrollment(
                                $request,
                                $student
                            );

                            // sending the mail
                            // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                                new EnrollmentCreated($courseEnrollment)
                            );
                            return $courseEnrollment;
                        }
                    }
                    // Attach Tags to Student model
                    $this->attachTags($request, $student);

                    $courseEnrollment = $this->createCourseEnrollment(
                        $request,
                        $student
                    );

                    // sending the mail
                    // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                        new EnrollmentCreated($courseEnrollment)
                    );
                    // call method to trigger event for send data to student journey
                    $this->triggerCourseEnrollmentEvent($student, $courseEnrollment, 'Course.Enrollment.AP');
                    return $courseEnrollment;
                });
            }

            // check for offer from old server
            if (
                isset($request->writtenassignment_id) &&
                $request->writtenassignment_id != ''
            ) {
                $request->request->add([
                    'course_id' => $request->writtenassignment_id
                ]);
                $enrollment = DB::transaction(function () use (
                    $student,
                    $request
                ) {
                    // Attach Tags to Student model
                    $this->attachTags($request, $student);

                    $courseEnrollment = $this->createCourseEnrollment(
                        $request,
                        $student
                    );

                    // sending the mail
                    // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                        new EnrollmentCreated($courseEnrollment)
                    );
                    return $courseEnrollment;
                });
            }

            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make(
                        $enrollment->fresh()
                    )
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }

        // create new student, & create enrollment
        if (is_array($request->course_id)) {
            // if course id passed as array
            $student = $this->studentRepository->create([
                'full_name' => $request['name'],
                'reg_code' => ' ',
                'email' => $request['email'],
                'phone' => $request['phone'],
                'password' => $this->studentController->generatePassword([
                    'full_name' => $request->input('name'),
                    'email' => $request->input('email')
                ]),
                'status' => Student::ACTIVE,
                'country_id' => $request['country_id'],
                'created_by' => $request['created_by']
            ]);
            $student->update([
                'reg_code' => $this->studentController->generateRegistrationCode(
                    $student->id
                )
            ]);
            if ($student) {
                foreach ($request->course_id as $value) {
                    $request->request->add(['course_id' => $value]);
                    $enrollment = DB::transaction(function () use (
                        $student,
                        $request
                    ) {
                        // Attach Tags to Student model
                        $this->attachTags($request, $student);

                        $courseEnrollment = $this->createCourseEnrollment(
                            $request,
                            $student
                        );

                        // sending the mail
                        // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                            new EnrollmentCreated($courseEnrollment)
                        );
                        return $courseEnrollment;
                    });
                }
            }
        } else {
            // if single course id
            $enrollment = DB::transaction(function () use ($student, $request) {
                $student = $this->studentRepository->create([
                    'full_name' => $request['name'],
                    'reg_code' => ' ',
                    'email' => $request['email'],
                    'phone' => $request['phone'],
                    'password' => $this->studentController->generatePassword([
                        'full_name' => $request->input('name'),
                        'email' => $request->input('email')
                    ]),
                    'status' => Student::ACTIVE,
                    'country_id' => $request['country_id'],
                    'created_by' => $request['created_by']
                ]);
                $student->update([
                    'reg_code' => $this->studentController->generateRegistrationCode(
                        $student->id
                    )
                ]);

                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        // update student id
                        $courseEnrollment = $this->updateStudentCourseEnrollment(
                            $enrollment_with_order_id,
                            $student,
                            $request
                        );

                        // sending the mail
                        // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                            new EnrollmentCreated($courseEnrollment)
                        );
                        return $courseEnrollment;
                    } else {
                        // Attach Tags to Student model
                        $this->attachTags($request, $student);

                        $courseEnrollment = $this->createCourseEnrollment(
                            $request,
                            $student
                        );

                        // sending the mail
                        // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                            new EnrollmentCreated($courseEnrollment)
                        );
                        return $courseEnrollment;
                    }
                }

                // Attach Tags to Student model
                $this->attachTags($request, $student);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );

                // sending the mail
                // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                    Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                    new EnrollmentCreated($courseEnrollment)
                );
                    // call method to trigger event for send data to student journey
                    $this->triggerCourseEnrollmentEvent($student, $courseEnrollment, 'Course.Enrollment.AP');
                return $courseEnrollment;
            });
        }

        // check for offer from old server
        if (
            isset($request->writtenassignment_id) &&
            $request->writtenassignment_id != ''
        ) {
            $request->request->add([
                'course_id' => $request->writtenassignment_id
            ]);
            $enrollment = DB::transaction(function () use ($student, $request) {
                // Attach Tags to Student model
                $this->attachTags($request, $student);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );

                // sending the mail
                // Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                    Mail::to([$student->email,'chhandak@lawsikho.in'])->queue(

                    new EnrollmentCreated($courseEnrollment)
                );
                return $courseEnrollment;
            });
        }

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param StoreEnrollmentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store_from_lawsikho(StoreEnrollmentRequest $request): mixed
    {
        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }

        // checking if the email exists in students table
        if (
            $student = $this->studentRepository->find(
                'email',
                $request['email']
            )
        ) {
            // check if same course, batch exist for same student
            // batch will come from lawsikho after 2/3 months. Don't Delete! 30.10.22
            // $check = Enrollment::where('course_id', $request->course_id)
            //     ->where('batch_id', $request->batch_id)
            //     ->where('student_id', $student->id)
            //     ->first();
            // if ($check) {
            //     return apiResponse(
            //         '',
            //         'This Student Is Already Enrolled with same batch for this course, Please try with another batch'
            //     );
            // }

            if (is_array($request->course_id)) {
                // bootcamp course enrollment
                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        $changeStudentID = false;
                        if (
                            $enrollment_with_order_id->student_id !=
                            $student->id
                        ) {
                            $changeStudentID = true;
                        }
                        // update student id
                        $courseEnrollment = $this->updateStudentCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student
                        );

                        if ($changeStudentID) {
                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                        }
                        // trigger event for send bootcamp purchased data to student log
                        $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        return $courseEnrollment;
                    } else {
                        $lastEnrollment = null;
                        foreach ($request->course_id as $value) {
                            $newRequest = new StoreEnrollmentRequest();
                            $newRequest = $request;
                            $newRequest->request->add(['course_id' => $value]);
                            $newRequest->request->remove('batch_id');

                            // $request->request->add(['course_id' => $value]);
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $newRequest,
                                $value
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($newRequest, $student);

                                // CHECK FOR DEFAULT COURSE
                                if (
                                    $newRequest->has('default_course_id') &&
                                    $newRequest->has('default_batch_id')
                                ) {
                                    if (
                                        $newRequest->default_course_id == $value
                                    ) {
                                        $newRequest->request->add([
                                            'batch_id' =>
                                            $newRequest->default_batch_id
                                        ]);
                                    }
                                }

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $newRequest,
                                    $student
                                );

                                $newRequest = null;

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for send bootcamp purchased data to student log
                                return $courseEnrollment;
                            });
                            $lastEnrollment = $enrollment;
                        }
                        $this->triggerBootcampEnrollmentEvent($student, $lastEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        // check for offer from old server
                        if (
                            isset($request->writtenassignment_id) &&
                            $request->writtenassignment_id != ''
                        ) {
                            $request->request->add([
                                'course_id' => $request->writtenassignment_id
                            ]);
                            if ($request->has('batch_id')) {
                                $request->request->remove('batch_id');
                            }
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $request
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($request, $student);

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $request,
                                    $student
                                );

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for send bootcamp purchased data to student log
                                // $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                    }
                } else {
                    $lastEnrollment = null;
                    foreach ($request->course_id as $value) {
                        $newRequest = new StoreEnrollmentRequest();
                        $newRequest = $request;
                        $newRequest->request->add(['course_id' => $value]);
                        $newRequest->request->remove('batch_id');
                        // $request->request->add(['course_id' => $value]);
                        $enrollment = DB::transaction(function () use (
                            $student,
                            $newRequest,
                            $value
                        ) {
                            // Attach Tags to Student model
                            $this->attachTags($newRequest, $student);

                            // CHECK FOR DEFAULT COURSE
                            // CHECK FOR DEFAULT COURSE
                            if (
                                $newRequest->has('default_course_id') &&
                                $newRequest->has('default_batch_id')
                            ) {
                                if ($newRequest->default_course_id == $value) {
                                    $newRequest->request->add([
                                        'batch_id' =>
                                        $newRequest->default_batch_id
                                    ]);
                                }
                            }

                            $courseEnrollment = $this->createCourseEnrollment(
                                $newRequest,
                                $student
                            );

                            $newRequest = null;

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            // trigger event for send bootcamp purchased data to student log
                            return $courseEnrollment;
                        });
                        $lastEnrollment = $enrollment;
                    }
                    $this->triggerBootcampEnrollmentEvent($student, $lastEnrollment, 'Bootcamp.Enrollment.Lawsikho');

                    // check for offer from old server
                    if (
                        isset($request->writtenassignment_id) &&
                        $request->writtenassignment_id != ''
                    ) {
                        $request->request->add([
                            'course_id' => $request->writtenassignment_id
                        ]);
                        if ($request->has('batch_id')) {
                            $request->request->remove('batch_id');
                        }
                        $enrollment = DB::transaction(function () use (
                            $student,
                            $request
                        ) {
                            // Attach Tags to Student model
                            $this->attachTags($request, $student);

                            $courseEnrollment = $this->createCourseEnrollment(
                                $request,
                                $student
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            // trigger event for send bootcamp purchased data to student log
                            // $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                            return $courseEnrollment;
                        });
                    }
                }
            } else {
                // single course id
                $enrollment = DB::transaction(function () use (
                    $student,
                    $request
                ) {
                    if (
                        isset($request->ls_order_id) &&
                        $request->ls_order_id != ''
                    ) {
                        $enrollment_with_order_id = Enrollment::where(
                            'ls_order_id',
                            $request->ls_order_id
                        )->first();
                        if ($enrollment_with_order_id) {
                            // update student id
                            $courseEnrollment = $this->updateStudentSingleCourseEnrollmentFromLawsikho(
                                $enrollment_with_order_id,
                                $student,
                                $request
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            // trigger event to send course data to student log
                            $this->triggerCourseEnrollmentEvent($student, $courseEnrollment, 'Course.Enrollment.Lawsikho');
                            return $courseEnrollment;
                        } else {
                            // Attach Tags to Student model
                            $this->attachTags($request, $student);

                            $courseEnrollment = $this->createCourseEnrollment(
                                $request,
                                $student
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            $this->triggerCourseEnrollmentEvent($student, $courseEnrollment, 'Course.Enrollment.Lawsikho');
                            return $courseEnrollment;
                        }
                    }
                    // Attach Tags to Student model
                    $this->attachTags($request, $student);

                    $courseEnrollment = $this->createCourseEnrollment(
                        $request,
                        $student
                    );

                    // sending the mail
                    Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        new EnrollmentCreated($courseEnrollment)
                    );
                    $this->triggerCourseEnrollmentEvent($student, $courseEnrollment, 'Course.Enrollment.Lawsikho');
                    return $courseEnrollment;
                });
            }

            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make(
                        $enrollment->fresh()
                    )
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }

        // Get Country Code
        $country = Country::where('phone_code', $request->countryCode)->first();
        if (!$country) {
            $country = Country::where('phone_code', 91)->first();
        }

        // create new student, & create enrollment
        if (is_array($request->course_id)) {

            // if course id passed as array
            $student = $this->studentRepository->create([
                'full_name' => $request['name'],
                'reg_code' => ' ',
                'email' => $request['email'],
                'phone' => $request['phone'],
                'password' => $this->studentController->generatePassword([
                    'full_name' => $request->input('name'),
                    'email' => $request->input('email')
                ]),
                'status' => Student::ACTIVE,
                'created_by' => $request['created_by'],
                'country_id' => $country->id
            ]);
            $student->update([
                'reg_code' => $this->studentController->generateRegistrationCode(
                    $student->id
                )
            ]);
            if ($student) {
                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        $changeStudentID = false;
                        if (
                            $enrollment_with_order_id->student_id !=
                            $student->id
                        ) {
                            $changeStudentID = true;
                        }
                        // update student id
                        $courseEnrollment = $this->updateStudentCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student
                        );

                        if ($changeStudentID) {
                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                        }
                        // trigger event for bootcamp enrollment to send data to student journey
                        $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        return $courseEnrollment;
                    } else {
                        $lastEnrollment = null;
                        foreach ($request->course_id as $value) {
                            $newRequest = new StoreEnrollmentRequest();
                            $newRequest = $request;
                            $newRequest->request->add(['course_id' => $value]);
                            $newRequest->request->remove('batch_id');
                            // $request->request->add(['course_id' => $value]);
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $newRequest,
                                $value
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($newRequest, $student);

                                // CHECK FOR DEFAULT COURSE
                                if (
                                    $newRequest->has('default_course_id') &&
                                    $newRequest->has('default_batch_id')
                                ) {
                                    if (
                                        $newRequest->default_course_id == $value
                                    ) {
                                        $newRequest->request->add([
                                            'batch_id' =>
                                            $newRequest->default_batch_id
                                        ]);
                                    }
                                }

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $newRequest,
                                    $student
                                );

                                $newRequest = null;

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for bootcamp enrollment to send data to student journey
                                return $courseEnrollment;
                            });
                            $lastEnrollment = $enrollment;
                        }
                        $this->triggerBootcampEnrollmentEvent($student, $lastEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        // check for offer from old server
                        if (
                            isset($request->writtenassignment_id) &&
                            $request->writtenassignment_id != ''
                        ) {
                            $request->request->add([
                                'course_id' => $request->writtenassignment_id
                            ]);
                            if ($request->has('batch_id')) {
                                $request->request->remove('batch_id');
                            }
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $request
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($request, $student);

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $request,
                                    $student
                                );

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for bootcamp enrollment to send data to student journey
                                // $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                    }
                }
            }
        } else {
            // if single course id
            $enrollment = DB::transaction(function () use ($student, $request, $country) {
                $student = $this->studentRepository->create([
                    'full_name' => $request['name'],
                    'reg_code' => ' ',
                    'email' => $request['email'],
                    'phone' => $request['phone'],
                    'password' => $this->studentController->generatePassword([
                        'full_name' => $request->input('name'),
                        'email' => $request->input('email')
                    ]),
                    'status' => Student::ACTIVE,
                    'created_by' => $request['created_by'],
                    'country_id' => $country->id
                ]);
                $student->update([
                    'reg_code' => $this->studentController->generateRegistrationCode(
                        $student->id
                    )
                ]);

                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        // update student id
                        $courseEnrollment = $this->updateStudentSingleCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student,
                            $request
                        );

                        // sending the mail
                        Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                            new EnrollmentCreated($courseEnrollment)
                        );
                        $this->triggerCourseEnrollmentEvent(
                            $student,
                            $courseEnrollment,
                            'Course.Enrollment.Lawsikho'
                        );
                        return $courseEnrollment;
                    } else {
                        // Attach Tags to Student model
                        $this->attachTags($request, $student);

                        $courseEnrollment = $this->createCourseEnrollment(
                            $request,
                            $student
                        );

                        // sending the mail
                        Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                            new EnrollmentCreated($courseEnrollment)
                        );
                        $this->triggerCourseEnrollmentEvent(
                            $student,
                            $courseEnrollment,
                            'Course.Enrollment.Lawsikho'
                        );
                        return $courseEnrollment;
                    }
                }

                // Attach Tags to Student model
                $this->attachTags($request, $student);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );

                // sending the mail
                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                    new EnrollmentCreated($courseEnrollment)
                );
                $this->triggerCourseEnrollmentEvent(
                    $student,
                    $courseEnrollment,
                    'Course.Enrollment.Lawsikho'
                );
                return $courseEnrollment;
            });
        }

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    public function store_from_revenue(StoreEnrollmentRequest $request): mixed
    {
        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }

        // checking if the email exists in students table
        if (
            $student = $this->studentRepository->find(
                'email',
                $request['email']
            )
        ) {
            if (is_array($request->course_id)) {
                // bootcamp course enrollment
                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        $changeStudentID = false;
                        if (
                            $enrollment_with_order_id->student_id !=
                            $student->id
                        ) {
                            $changeStudentID = true;
                        }
                        // update student id
                        $courseEnrollment = $this->updateStudentCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student
                        );

                        if ($changeStudentID) {
                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                        }
                        // trigger event for bootcamp enrollment to send data to student log
                        $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        return $courseEnrollment;
                    } else {
                        foreach ($request->course_id as $value) {
                            $newRequest = new StoreEnrollmentRequest();
                            $newRequest = $request->except([
                                'course_id',
                                'batch_id'
                            ]);
                            $newRequest['course_id'] = (string) $value;
                            $newRequest['created_by'] = null;

                            // $request->request->add(['course_id' => $value]);
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $newRequest,
                                $value
                            ) {
                                $newRequest = collect($newRequest);
                                // Attach Tags to Student model
                                $this->attachTags($newRequest, $student);

                                // CHECK FOR DEFAULT COURSE
                                if (
                                    $newRequest->has('default_course_id') &&
                                    $newRequest->has('default_batch_id')
                                ) {
                                    if (
                                        $newRequest->default_course_id == $value
                                    ) {
                                        $newRequest->request->add([
                                            'batch_id' =>
                                            $newRequest->default_batch_id
                                        ]);
                                    }
                                }

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $newRequest,
                                    $student
                                );

                                $newRequest = null;

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );

                                // trigger event for bootcamp enrollment to send data to student log
                                $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                        // check for offer from old server
                        if (
                            isset($request->writtenassignment_id) &&
                            $request->writtenassignment_id != ''
                        ) {
                            $request->except(['course_id']);
                            $request['course_id'] =
                                $request->writtenassignment_id;
                            if ($request->has('batch_id')) {
                                $request->request->remove('batch_id');
                            }
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $request
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($request, $student);

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $request,
                                    $student
                                );

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for bootcamp enrollment to send data to student log
                                $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                    }
                } else {
                    foreach ($request->course_id as $value) {
                        $newRequest = new StoreEnrollmentRequest();
                        $newRequest = $request->except([
                            'course_id',
                            'batch_id'
                        ]);
                        $newRequest['course_id'] = (string) $value;
                        $newRequest['created_by'] = null;
                        // $newRequest->request->remove('batch_id');
                        // $request->request->add(['course_id' => $value]);
                        $enrollment = DB::transaction(function () use (
                            $student,
                            $newRequest,
                            $value
                        ) {
                            $newRequest = collect($newRequest);
                            // Attach Tags to Student model
                            // $this->attachTags($newRequest, $student);
                            // return 1;

                            // CHECK FOR DEFAULT COURSE
                            // CHECK FOR DEFAULT COURSE
                            if (
                                $newRequest->has('default_course_id') &&
                                $newRequest->has('default_batch_id')
                            ) {
                                if ($newRequest->default_course_id == $value) {
                                    $newRequest->request->add([
                                        'batch_id' =>
                                        $newRequest->default_batch_id
                                    ]);
                                }
                            }

                            $courseEnrollment = $this->createCourseEnrollment(
                                $newRequest,
                                $student
                            );

                            $newRequest = null;

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );

                            // trigger event for bootcamp enrollment to send data to student log
                            $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                            return $courseEnrollment;
                        });
                    }

                    // check for offer from old server
                    if (
                        isset($request->writtenassignment_id) &&
                        $request->writtenassignment_id != ''
                    ) {
                        $request->except(['course_id']);
                        $request['course_id'] = $request->writtenassignment_id;
                        if ($request->has('batch_id')) {
                            $request->request->remove('batch_id');
                        }
                        $enrollment = DB::transaction(function () use (
                            $student,
                            $request
                        ) {
                            // Attach Tags to Student model
                            $this->attachTags($request, $student);

                            $courseEnrollment = $this->createCourseEnrollment(
                                $request,
                                $student
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );

                            // trigger event for bootcamp enrollment to send data to student log
                            $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                            return $courseEnrollment;
                        });
                    }
                }
            } else {
                // single course id
                $enrollment = DB::transaction(function () use (
                    $student,
                    $request
                ) {
                    if (
                        isset($request->ls_order_id) &&
                        $request->ls_order_id != ''
                    ) {
                        $enrollment_with_order_id = Enrollment::where(
                            'ls_order_id',
                            $request->ls_order_id
                        )->first();
                        if ($enrollment_with_order_id) {
                            // update student id
                            $courseEnrollment = $this->updateStudentSingleCourseEnrollmentFromLawsikho(
                                $enrollment_with_order_id,
                                $student,
                                $request
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            return $courseEnrollment;
                        } else {
                            // Attach Tags to Student model
                            $this->attachTags($request, $student);

                            $courseEnrollment = $this->createCourseEnrollment(
                                $request,
                                $student
                            );

                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                            return $courseEnrollment;
                        }
                    }
                    // Attach Tags to Student model
                    $this->attachTags($request, $student);

                    $courseEnrollment = $this->createCourseEnrollment(
                        $request,
                        $student
                    );

                    // sending the mail
                    Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                        new EnrollmentCreated($courseEnrollment)
                    );
                    return $courseEnrollment;
                });
            }

            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make(
                        $enrollment->fresh()
                    )
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }

        // create new student, & create enrollment
        if (is_array($request->course_id)) {
            // if course id passed as array
            $student = $this->studentRepository->create([
                'full_name' => $request['name'],
                'reg_code' => ' ',
                'email' => $request['email'],
                'phone' => $request['phone'],
                'password' => $this->studentController->generatePassword([
                    'full_name' => $request->input('name'),
                    'email' => $request->input('email')
                ]),
                'status' => Student::ACTIVE,
                'created_by' => $request['created_by']
            ]);
            $student->update([
                'reg_code' => $this->studentController->generateRegistrationCode(
                    $student->id
                )
            ]);
            if ($student) {
                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        $changeStudentID = false;
                        if (
                            $enrollment_with_order_id->student_id !=
                            $student->id
                        ) {
                            $changeStudentID = true;
                        }
                        // update student id
                        $courseEnrollment = $this->updateStudentCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student
                        );

                        if ($changeStudentID) {
                            // sending the mail
                            Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                new EnrollmentCreated($courseEnrollment)
                            );
                        }
                        // trigger event for bootcamp enrollment to send data to student log
                        $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                        return $courseEnrollment;
                    } else {
                        foreach ($request->course_id as $value) {
                            $newRequest = new StoreEnrollmentRequest();
                            $newRequest = $request;
                            $newRequest->request->add(['course_id' => $value]);
                            $newRequest->request->remove('batch_id');
                            // $request->request->add(['course_id' => $value]);
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $newRequest,
                                $value
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($newRequest, $student);

                                // CHECK FOR DEFAULT COURSE
                                if (
                                    $newRequest->has('default_course_id') &&
                                    $newRequest->has('default_batch_id')
                                ) {
                                    if (
                                        $newRequest->default_course_id == $value
                                    ) {
                                        $newRequest->request->add([
                                            'batch_id' =>
                                            $newRequest->default_batch_id
                                        ]);
                                    }
                                }

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $newRequest,
                                    $student
                                );

                                $newRequest = null;

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );
                                // trigger event for bootcamp enrollment to send data to student log
                                $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                        // check for offer from old server
                        if (
                            isset($request->writtenassignment_id) &&
                            $request->writtenassignment_id != ''
                        ) {
                            $request->request->add([
                                'course_id' => $request->writtenassignment_id
                            ]);
                            if ($request->has('batch_id')) {
                                $request->request->remove('batch_id');
                            }
                            $enrollment = DB::transaction(function () use (
                                $student,
                                $request
                            ) {
                                // Attach Tags to Student model
                                $this->attachTags($request, $student);

                                $courseEnrollment = $this->createCourseEnrollment(
                                    $request,
                                    $student
                                );

                                // sending the mail
                                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                                    new EnrollmentCreated($courseEnrollment)
                                );

                                // trigger event for bootcamp enrollment to send data to student log
                                $this->triggerBootcampEnrollmentEvent($student, $courseEnrollment, 'Bootcamp.Enrollment.Lawsikho');
                                return $courseEnrollment;
                            });
                        }
                    }
                }
            }
        } else {
            // if single course id
            $enrollment = DB::transaction(function () use ($student, $request) {
                $student = $this->studentRepository->create([
                    'full_name' => $request['name'],
                    'reg_code' => ' ',
                    'email' => $request['email'],
                    'phone' => $request['phone'],
                    'password' => $this->studentController->generatePassword([
                        'full_name' => $request->input('name'),
                        'email' => $request->input('email')
                    ]),
                    'status' => Student::ACTIVE,
                    'created_by' => $request['created_by']
                ]);
                $student->update([
                    'reg_code' => $this->studentController->generateRegistrationCode(
                        $student->id
                    )
                ]);

                if (
                    isset($request->ls_order_id) &&
                    $request->ls_order_id != ''
                ) {
                    $enrollment_with_order_id = Enrollment::where(
                        'ls_order_id',
                        $request->ls_order_id
                    )->first();
                    if ($enrollment_with_order_id) {
                        // update student id
                        $courseEnrollment = $this->updateStudentSingleCourseEnrollmentFromLawsikho(
                            $enrollment_with_order_id,
                            $student,
                            $request
                        );

                        // sending the mail
                        Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                            new EnrollmentCreated($courseEnrollment)
                        );
                        return $courseEnrollment;
                    } else {
                        // Attach Tags to Student model
                        $this->attachTags($request, $student);

                        $courseEnrollment = $this->createCourseEnrollment(
                            $request,
                            $student
                        );

                        // sending the mail
                        Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                            new EnrollmentCreated($courseEnrollment)
                        );
                        return $courseEnrollment;
                    }
                }

                // Attach Tags to Student model
                $this->attachTags($request, $student);

                $courseEnrollment = $this->createCourseEnrollment(
                    $request,
                    $student
                );

                // sending the mail
                Mail::to([$student->email,env('ADMIN_EMAIL_ID')])->queue(
                    new EnrollmentCreated($courseEnrollment)
                );
                return $courseEnrollment;
            });
        }

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateEnrollmentRequest $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function update(
        UpdateEnrollmentRequest $request,
        Enrollment $enrollment
    ): JsonResponse {

        $student = Student::find($enrollment->student_id);
        if ($request->status == Enrollment::ACTIVE && $student->status != Student::ACTIVE) {
            return $this->apiResponse(
                [],
                'enrollment cannot be activate when student is deactivate',
                'error',
                422
            );
        }
        // check if same course, batch exist for same student
        if ($request->status == Enrollment::ACTIVE && $enrollment->batch_id && $enrollment->course_id) {
            $existEnrollment = Enrollment::where('course_id', $enrollment->course_id)
                ->where('batch_id', $enrollment->batch_id)
                ->where('student_id', $enrollment->student_id)
                ->where('status', '!=', Enrollment::PENDING)
                ->first();
            if ($existEnrollment) {
                return $this->apiResponse(
                    [],
                    'You cannot activate this enrollment as this student is already Enrolled with same batch for this course with active enrollment',
                    'error',
                    422
                );
            }
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $this->enrollmentRepo->update(
            $enrollment->id,
            $request->only('status', 'updated_by')
        );
        $this->triggerEnrollmentUpdateEvent($request->status,$enrollment, 'Enrollment.Updated.AP');
        // DEACTIVATING COMMENT
        // $this->deactivate_comment(
        //     $enrollment->id,
        //     $request->only('status', 'comment', 'updated_by')
        // );

        // ACTIVITY
        if ($request->status == Enrollment::ACTIVE) {
            $event = 'Enrollment Activated';
        }
        if ($request->status == Enrollment::PENDING) {
            $apiUrl = config('app.REVENUE_API_GATEWAY') . '/student/batch/assign';     // Retrieve API URL from .env or use a direct value
            $params = [
                'order_id' => $enrollment->ls_order_id,
                'batch_id' => null,
                'batch_name' => null,
                'student_email' => $enrollment->student->email,
                'brand_id' => 1,
            ];

            Http::post($apiUrl, $params);

            // Handle the response and errors...
        }
        $actionBy = auth()->user();
        activity()
            ->on($enrollment)
            ->by($actionBy)
            ->withProperties([
                'enrollment_id' => $enrollment->id
            ])
            ->event($event ?? 'Enrollment Deactivated')
            ->log($request->comment);

        Mail::to([$enrollment->student->email,env('ADMIN_EMAIL_ID')])->queue(
            new EnrollmentUpdated($request->get('status'))
        );

        // if enrollnment has student and batch then check if batch exsit at edmingle then add student to batch at edmingle on activationa and remove student on deactivation
        if ($enrollment->student_id && $enrollment->batch_id) {
            $student = Student::find($enrollment->student_id);
            $studentLmsId = $student->lms_id;
            if ($studentLmsId) {
                $edmingleBatchId = EdmingleBatch::where('batch_id', $enrollment->batch_id)
                ->where('course_id', $enrollment->course_id)
                ->first();
                if ($edmingleBatchId) {
                    // if doing enrollment active then addStuden else remove student
                    $response =  ($request->status == Enrollment::ACTIVE && $student->status == Student::ACTIVE) ? $this->assignStudentToEdmingleBatch($request, $edmingleBatchId->edmingle_batch_id, $enrollment, studentId: $studentLmsId) : $this->removeStudentToEdmingleBatch($edmingleBatchId->edmingle_batch_id, $studentLmsId);
                    //return $response;
                    if ($response && $response['status'] === 'error') {
                        return $this->apiResponse(
                            ['error' => 'Student is not added or removed at Edmingle'],
                            400
                        );
                    }
                }
            }
        }


        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment updated successfully'
        );
    }
}
