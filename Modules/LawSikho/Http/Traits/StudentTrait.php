<?php

namespace Modules\LawSikho\Http\Traits;

use App\Models\User;
use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash as FacadesHash;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Country\Entities\Country;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\LawSikho\Http\Requests\StoreStudentRequest;
use Modules\LawSikho\Http\Requests\UpdateLMSIDRequest;
use Modules\LawSikho\Http\Requests\UpdateStudentAddressRequest;
use Modules\LawSikho\Http\Resources\StudentResource;
use Modules\LawSikho\Http\Resources\StudentResourceIdWise;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Str;
use Throwable;
use Illuminate\Support\Facades\Mail;


trait StudentTrait
{

    private string $revokeMsgRS = 'Revoked From Revenue System';
    private string $revokeMsgLS = 'Revoked From Lawsikho';
    private string $noDataFound = 'No Record Found';

    /**
     * @param StoreStudentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function add_student(StoreStudentRequest $request): mixed
    {

        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }
        $email = Student::where('email', $request->email)->first();
        if ($email) {
            if ($request->address != null) {

                // Get Country Code
                $country = Country::where('phone_code', $request->countryCode)->first();
                if (!$country) {
                    $country = Country::where('phone_code', 91)->first();
                }

                $email->update([
                    'state' => $request->state ?? $email->state,
                    'city' => $request->city ?? $email->city,
                    'address' => $request->address ?? $email->address,
                    'pin_code' => $request->zipcode ?? $email->pin_code,
                    'country' => $request->country ?? $email->country,
                    'phone' => $request->phone ?? $email->phone,
                    'country_id' => $country->id,
                    'lms_id' => $request->lms_id ?? $email->lms_id,
                ]);
            }
            return apiResponse(
                [
                    'student' => $email
                ],
                'Student Exist',
                statusCode: 201
            );
        } else {
            if (
                $request->full_name == null ||
                $request->phone == null ||
                $request->status == null
            ) {
                return apiResponse(
                    [
                        'message' => 'Full Name, Phone, Status Can\'t be null'
                    ],
                    'Field Required',
                    statusCode: 422
                );
            }
        }

        // Get Country Code
        $country = Country::where('phone_code', $request->countryCode)->first();
        if (!$country) {
            $country = Country::where('phone_code', 91)->first();
        }

        $student = DB::transaction(function () use ($request, $country) {
            $student = $this->studentRepo->create([
                'full_name' => $request->full_name,
                'reg_code' => ' ',
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->has('password')
                    ? Hash::make($request->password)
                    : $this->generatePassword($request->toArray()),
                'status' => $request->status,
                'state' => $request->state ?? null,
                'city' => $request->city ?? null,
                'address' => $request->address ?? null,
                'pin_code' => $request->zipcode ?? null,
                'country' => $request->country ?? null,
                'kanboard_id' => $request->kanboard_id ?? null,
                'forum_id' => $request->forum_id ?? null,
                'forum_pass' => $request->forum_pass ?? null,
                'lms_id' => $request->lms_id ?? null,
                'forum_access_token' => $request->forum_access_token ?? null,
                'forum_token_time' => $request->forum_token_time ?? null,
                'created_by' => $request->created_by,
                'country_id' => $country->id,
            ]);
            $student->update([
                'reg_code' => $this->generateRegistrationCode($student->id)
            ]);

            $this->attachTags($request, $student);
            return $student;
        });

        return apiResponse(
            [
                'student' => StudentResource::make($student->fresh())
            ],
            'Student created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $request
     * @return string
     */
    public function generatePassword($request): string
    {
        $password = Str::random(8);
        Mail::to($request['email'])->cc(env('ADMIN_EMAIL_ID'))->queue(
            // WE'VE CHANGED THIS BECAUSE REQUEST IS COMING AS AN ARRAY
            new StudentPasswordGeneration([
                'full_name' => $request['full_name'],
                'password' => $password,
                'email' => $request['email']
            ])
        );
        return Hash::make($password);
    }

    /**
     * @return string
     */
    public function generateRegistrationCode($student_id): string
    {
        return 'STU' . now()->format('Ymd') . '/' . $student_id;
    }

    /**
     * @param $request
     * @param $student
     * @return void
     */
    protected function attachTags($request, $student): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => 1
                    ]);
                    $student->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $student->tags()->attach($tag->id, []);
                }
            }
        }
    }

    public function update_student_address(UpdateStudentAddressRequest $request)
    {
        // Get Country Code
        $country = Country::where('phone_code', $request->countryCode)->first();
        if (!$country) {
            $country = Country::where('phone_code', 91)->first();
        }

        $student = Student::where('email', $request->email)->first();
        if ($student) {
            $student = Student::find($student->id);
            $student->address = $request->address;
            $student->city = $request->city;
            $student->country = $request->country;
            $student->pin_code = $request->zip_code;
            $student->state = $request->state ?? null;
            $student->phone = $request->phone;
            $student->country_id = $country->id;
            $student->save();

            // UPDATING BATCH ID WHILE UPDATING PROFILE FROM LAWSIKHO END
            if (
                $request->has('batch_id') &&
                $request->has('ap_course_id') &&
                $request->has('ls_order_id')
            ) {
                $checkIfAlreadyAssociate = Enrollment::where(
                    'student_id',
                    $student->id
                )
                    ->where('course_id', $request->ap_course_id)
                    ->where('batch_id', $request->batch_id)
                    ->count();
                if ($checkIfAlreadyAssociate > 0) {
                    return response(
                        [
                            'status' => 'error',
                            'error' => null,
                            'data' =>
                            'This Course, & Batch is already associated with this student'
                        ],
                        422
                    );
                } else {
                    // CHECK IF LS ORDER ID EXIST OR NOT
                    $checkIfLSOrderIDExist = Enrollment::where(
                        'course_id',
                        $request->ap_course_id
                    )
                        ->where('ls_order_id', $request->ls_order_id)
                        ->where('student_id', $student->id)
                        ->whereNull('bootcamp_id')
                        ->whereNull('bootcamp_name')
                        ->whereNull('package_id')
                        ->first();
                    if ($checkIfLSOrderIDExist) {
                        // get course_expiry_date
                        $duration_days_count = Course::query()
                            ->where('id', $request->ap_course_id)
                            ->first();
                        $expiry_date = Carbon::now()->addDays(
                            $duration_days_count->duration_days
                        );

                        $checkIfLSOrderIDExist->update([
                            'batch_id' => $request->batch_id,
                            'batch_assigned_by' => auth()->user()->id ?? 1,
                            'enrollment_expire_at' => $expiry_date,
                            'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                                $checkIfLSOrderIDExist->id,
                                $request->ap_course_id,
                                $request->batch_id
                            ),
                            'enrollment_code_created_at' => now()
                        ]);
                    } else {
                        return response(
                            [
                                'status' => 'error',
                                'error' => null,
                                'data' =>
                                'This LS Order ID not exist at all, or not associated with this student, & course'
                            ],
                            422
                        );
                    }
                }
            }

            if ($student) {
                return [
                    'status' => 'success',
                    'error' => null,
                    'data' => 'Address Updated'
                ];
            } else {
                return [
                    'status' => 'error',
                    'error' => null,
                    'data' => 'Address Not Updated'
                ];
            }
        } else {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'data' => $this->noDataFound
                ],
                422
            );
        }
    }

    /**
     * @param int $enrollmentId
     * @param int $courseId
     * @param int $batchId
     * @return string
     */
    private function generateEnrollmentCodeForCourse(
        int $enrollmentId,
        int $courseId,
        int $batchId
    ): string {
        return 'LS/' . $courseId . '/' . $batchId . '/' . $enrollmentId;
    }

    public function get_student_address(Request $request)
    {
        $student = Student::where('email', $request->email)->first();
        if ($student) {
            return [
                'status' => 'success',
                'error' => null,
                'data' => [
                    'address' => $student->address,
                    'city' => $student->city,
                    'country' => $student->country,
                    'zip_code' => $student->pin_code,
                    'state' => $student->state
                ]
            ];
        } else {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'data' => $this->noDataFound
                ],
                422
            );
        }
    }

    public function check_if_student_filled_enrollment_form(Request $request)
    {
        $student = Student::where('email', $request->email)->first();
        if ($student) {
            $student_id = $student->id;
        } else {
            return [
                'status' => 2,
                'data' => 'No Student Found',
                'error' => null
            ];
        }
        $if_filled = EnrollmentQuestionAnswer::where(
            'student_id',
            $student_id
        )->get();
        if (count($if_filled) > 0) {
            $res = [
                'status' => 1,
                'data' => 'Filled Enrollment Form',
                'error' => null
            ];
        } else {
            $res = [
                'status' => 0,
                'data' => 'Not Filled Enrollment Form',
                'error' => null
            ];
        }
        return $res;
    }

    public function check_student(Request $request)
    {
        $check = Student::where('email', $request->email)->first();

        if ($check) {
            return [
                'res' => 'Y',
                'data' => [
                    'p_image' => $check->image ?? null,
                    'id_image' => $check->id_image ?? null,
                    'cv' => $check->cv_title ?? null
                ],
                'message' => 'User Found'
            ];
        } else {
            return [
                'res' => 'N',
                'message' => 'User Not Found'
            ];
        }
    }

    public function check_lms(Request $request)
    {
        $student = Student::where('email', $request->email)->first();

        if ($student) {
            if (!is_null($student->lms_id)) {
                return [
                    'status' => 'success',
                    'lms_id' => $student->lms_id,
                    'message' => 'LMS ID FOUND!'
                ];
            } else {
                return [
                    'status' => 'error',
                    'message' => 'LMS ID NOT FOUND!'
                ];
            }
        } else {
            return [
                'status' => 'error',
                'message' => 'User Not Found'
            ];
        }
    }

    public function update_lms(UpdateLMSIDRequest $request)
    {
        $student = Student::where('email', $request->email)->first();
        if ($student) {
            $student = Student::find($student->id);
            $student->lms_id = $request->lms_id;
            $student->save();

            if ($student) {
                return [
                    'status' => 'success',
                    'error' => null,
                    'message' => 'LMS ID Updated'
                ];
            } else {
                return [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'LMS ID Not Updated'
                ];
            }
        } else {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'message' => $this->noDataFound
                ],
                422
            );
        }
    }

    public function active_access(Request $request)
    {
        $request->validate([
            'ls_order_id' => ['required', 'exists:enrollments,ls_order_id'],
            'email' => ['nullable', 'exists:students,email'],
            'name' => ['nullable']
        ]);

        // GET ENROLLMENT INFORMATION AGAINST LS ORDER ID
        $getEnrollment = Enrollment::where(
            'ls_order_id',
            $request->ls_order_id
        )->first();

        if ($getEnrollment) {
            // GET STUDENT INFO AGAINST THE ENROLLMENT
            $getStudent = Student::where(
                'id',
                $getEnrollment->student_id
            )->first();

            // ACTIVATE THE STUDENT
            $getStudent->update([
                'status' => Student::ACTIVE
            ]);

            // ACTIVATE THE ENROLLMENT
           Enrollment::where('student_id', $getStudent->id)
                ->where('ls_order_id', $request->ls_order_id)
                ->where('is_batch_migrated', Enrollment::BATCH_NOT_MIGRATED)
                ->update([
                    'status' => Enrollment::ACTIVE
                ]);
            $enrollments = Enrollment::where('student_id', $getStudent->id)
                ->where('ls_order_id', $request->ls_order_id)
                ->get();

            $actionBy = User::find(1);
            $pOn = new Enrollment();

            // LOG STUDENT
            activity()
                ->performedOn($getStudent)
                ->by($actionBy)
                ->withProperties([
                    'ls_order_id' => $request->ls_order_id
                ])
                ->event('Activate From Revenue System')
                ->log('student activated from revenue system');

            // LOG ENROLLMENT
            foreach ($enrollments as $value) {
                activity()
                    ->performedOn($value)
                    ->by($actionBy)
                    ->withProperties([
                        'ls_order_id' => $request->ls_order_id
                    ])
                    ->event('Activate From Revenue System')
                    ->log('enrollment activated from revenue system');
            }
            return response(
                [
                    'status' => 'success',
                    'error' => null,
                    'message' => 'Enrollment & Student Activated'
                ],
                200
            );
        } else {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'No Record Found Against This LS Order ID'
                ],
                422
            );
        }
    }

    public function revoke_access(Request $request)
    {
        $request->validate([
            'ls_order_id' => ['required', 'exists:enrollments,ls_order_id'],
            'email' => ['nullable', 'exists:students,email'],
            'name' => ['nullable']
        ]);
        // GET ENROLLMENT INFORMATION AGAINST LS ORDER ID
        $getEnrollment = Enrollment::where(
            'ls_order_id',
            $request->ls_order_id
        )->first();
        if ($getEnrollment) {
            // GET STUDENT INFO AGAINST THE ENROLLMENT
            $getStudent = Student::where(
                'id',
                $getEnrollment->student_id
            )->first();

            // GET DISTINCT LS ORDER ID ENROLLMENT AGAINST STUDENT
            $enrollments = Enrollment::where('student_id', $getStudent->id)
                ->where(function ($query) use ($request) {
                    $query
                        ->where(function ($query) use ($request) {
                            $query->where(
                                'ls_order_id',
                                '!=',
                                $request->ls_order_id
                            );
                        })
                        ->orWhere(function ($query) {
                            $query->whereNull('ls_order_id');
                        });
                })
                ->count();
            if ($enrollments > 0) {
                Enrollment::where('student_id', $getStudent->id)
                    ->where('ls_order_id', $request->ls_order_id)
                    ->update([
                        'status' => Enrollment::PENDING
                    ]);
                // for log
                $enrollments = Enrollment::where('student_id', $getStudent->id)
                    ->where('ls_order_id', $request->ls_order_id)
                    ->get();

                $actionBy = User::find(1);
                $pOn = new Enrollment();

                // CHECK IF FROM REVENUE
                if (
                    !is_null($request->ls_order_id) &&
                    !is_null($request->email) &&
                    !is_null($request->name)
                ) {
                    foreach ($enrollments as $value) {
                        activity()
                            ->performedOn($value)
                            ->by($actionBy)
                            ->withProperties([
                                'ls_order_id' => $request->ls_order_id,
                                'email' => $request->email,
                                'name' => $request->name
                            ])
                            ->event($this->revokeMsgRS)
                            ->log('enrollment revoked from revenue system');
                    }
                } else {
                    foreach ($enrollments as $value) {
                        activity()
                            ->performedOn($value)
                            ->by($actionBy)
                            ->withProperties([
                                'ls_order_id' => $request->ls_order_id
                            ])
                            ->event($this->revokeMsgLS)
                            ->log('enrollment revoked from lawsikho');
                    }
                }
                return response(
                    [
                        'status' => 'success',
                        'error' => null,
                        'message' =>
                        'Enrollment Deactivated since student is old'
                    ],
                    200
                );
            } else {
                $getStudent->update([
                    'status' => Student::PENDING
                ]);
                Enrollment::where('student_id', $getStudent->id)
                    ->where('ls_order_id', $request->ls_order_id)
                    ->update([
                        'status' => Enrollment::PENDING
                    ]);
                // for log
                $enrollments = Enrollment::where('student_id', $getStudent->id)
                    ->where('ls_order_id', $request->ls_order_id)
                    ->get();
                $actionBy = User::find(1);
                $pOn = new Enrollment();
                // CHECK IF FROM REVENUE
                if (
                    !is_null($request->ls_order_id) &&
                    !is_null($request->email) &&
                    !is_null($request->name)
                ) {
                    // LOG STUDENT
                    activity()
                        ->performedOn($getStudent)
                        ->by($actionBy)
                        ->withProperties([
                            'ls_order_id' => $request->ls_order_id
                        ])
                        ->event($this->revokeMsgRS)
                        ->log('student revoked from revenue system');

                    // LOG ENROLLMENT
                    foreach ($enrollments as $value) {
                        activity()
                            ->performedOn($value)
                            ->by($actionBy)
                            ->withProperties([
                                'ls_order_id' => $request->ls_order_id
                            ])
                            ->event($this->revokeMsgRS)
                            ->log('enrollment revoked from revenue system');
                    }
                } else {
                    // LOG STUDENT
                    activity()
                        ->performedOn($getStudent)
                        ->by($actionBy)
                        ->withProperties([
                            'ls_order_id' => $request->ls_order_id
                        ])
                        ->event($this->revokeMsgLS)
                        ->log('student revoked from lawsikho');

                    // LOG ENROLLMENT
                    foreach ($enrollments as $value) {
                        activity()
                            ->performedOn($value)
                            ->by($actionBy)
                            ->withProperties([
                                'ls_order_id' => $request->ls_order_id
                            ])
                            ->event($this->revokeMsgLS)
                            ->log('enrollment revoked from lawsikho');
                    }
                }
                return response(
                    [
                        'status' => 'success',
                        'error' => null,
                        'message' => 'Student & Enrollment Deactivated'
                    ],
                    200
                );
            }
        } else {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'No Record Found Against This LS Order ID'
                ],
                422
            );
        }
    }

    public function showEnrollmentNames()
    {
        $student = Student::where('email', request('email'))->first();

        if (!$student) {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'Student not found with this email'
                ],
                422
            );
        }

        $packages = $this->studentPackageEnrollmentPackageNames($student);
        $bootcamps = $this->studentBootcampsEnrollmentBootcampNames($student);
        $enrollments = $this->studentSimpleEnrollment($student);
        $allEnrollments = array_merge($enrollments, $bootcamps, $packages);

        return response()->json(
            [
                'status' => 'success',
                'message' => 'Successful',
                'data' => $allEnrollments
            ],
            200
        );
    }

    protected function studentPackageEnrollmentPackageNames(
        Student $student
    ): array {
        return $student
            ->enrollments()
            ->whereNotNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->whereNull('batch_id')
            ->get(['package_id'])
            ->map(function ($enrollment) {
                return $enrollment->package->name;
            })
            ->unique()
            ->values()
            ->all();
    }

    protected function studentBootcampsEnrollmentBootcampNames(
        Student $student
    ): array {
        return $student
            ->enrollments()
            ->whereNotNull('bootcamp_id')
            ->whereNull('package_id')
            ->get(['bootcamp_id', 'bootcamp_name', 'created_at'])
            ->map(function ($enrollment) {
                return $enrollment->bootcamp_name;
            })
            ->unique()
            ->values()
            ->all();
    }

    protected function studentSimpleEnrollment(Student $student): array
    {
        return $student
            ->enrollments()
            ->whereNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->where('status', Enrollment::ACTIVE)
            ->with(['course'])
            ->get()
            ->pluck('course.course_name')
            ->values()
            ->all();
    }

     // function to get all courses,bootcamps,packages names by email id
    public function getAllEnrollmentNames()
    {
        $student = Student::where('email', request('email'))->first();

        if (!$student) {
            return response(
                [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'Student not found with this email'
                ],
                422
            );
        }

        $packages = $this->studentAllPackageEnrollmentPackageNames($student);
        $bootcamps = $this->studentAllBootcampsEnrollmentBootcampNames($student);
        $enrollments = $this->studentAllSimpleEnrollment($student);
        // $allEnrollments = array_merge($enrollments, $bootcamps, $packages);
        $data = [
            'courses' => $enrollments,
            'bootcamps' => $bootcamps,
            'packages' => $packages
        ];
        return response()->json(
            [
                'status' => 'success',
                'message' => 'Successful',
                'data' => $data,
            ],
            200
        );
    }

    protected function studentAllPackageEnrollmentPackageNames(
        Student $student
    ): array {
        return $student
            ->enrollments()
            ->whereNotNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->whereNull('batch_id')
            ->with(['package'])
            ->get(['package_id'])
            ->map(function ($enrollment) {
                return [
                    'package_name' => $enrollment->package->name,
                    'image_path' => $enrollment->package->image_path,
                    ];
            })
            ->unique()
            ->values()
            ->all();
    }

    protected function studentAllBootcampsEnrollmentBootcampNames(
        Student $student
    ): array {
        return $student
            ->enrollments()
            ->whereNotNull('bootcamp_id')
            ->whereNull('package_id')
            ->get(['bootcamp_id', 'bootcamp_name', 'created_at'])
            ->map(function ($enrollment) {
                return [
                    'bootcamp_name' => $enrollment->bootcamp_name,
                    'image_path' => null,
                    ];
            })
            ->unique()
            ->values()
            ->all();
    }

    protected function studentAllSimpleEnrollment(Student $student): array
    {
        return $student
        ->enrollments()
        ->whereNull('package_id')
        ->whereNull('bootcamp_id')
        ->whereNull('bootcamp_name')
        ->where('status', Enrollment::ACTIVE)
        ->with(['course'])
        ->get()
        ->map(function ($enrollment) {
            return [
                'course_name' => $enrollment->course->course_name,
                'image_path' => $enrollment->course->image_path,
            ];
        })
        ->unique()
        ->values()
        ->all();
    }
    public function studentDetails($id)
    {
      $data = Student::where('id',$id)->get();
        $response= StudentResourceIdWise::collection($data
        );
        return response()->json(
            [    'data' => $response,
                'status' => 'success',
                
            ],
            200
        );
    }
    
}
