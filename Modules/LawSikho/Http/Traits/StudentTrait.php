<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mail;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\LawSikho\Http\Requests\StoreStudentRequest;
use Modules\LawSikho\Http\Requests\UpdateLMSIDRequest;
use Modules\LawSikho\Http\Requests\UpdateStudentAddressRequest;
use Modules\LawSikho\Http\Resources\StudentResource;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Str;
use Throwable;

trait StudentTrait
{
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
        $student = DB::transaction(function () use ($request) {
            $student = $this->studentRepo->create([
                'full_name' => $request->full_name,
                'reg_code' => " ",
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
                'created_by' => $request->created_by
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

    public function update_student_address(UpdateStudentAddressRequest $request)
    {
        $student = Student::where('email', $request->email)->first();
        if($student){
            $student = Student::find($student->id);
            $student->address = $request->address;
            $student->city = $request->city;
            $student->country = $request->country;
            $student->pin_code = $request->zip_code;
            $student->state = $request->state ?? null;
            $student->save();

            if($student){
                return [
                    'status' => 'success',
                    'error' => null,
                    'data' => 'Address Updated'
                ];
            } else{
                return [
                    'status' => 'error',
                    'error' => null,
                    'data' => 'Address Not Updated'
                ];
            }
        } else{
            return response([
                'status' => 'error',
                'error' => null,
                'data' => 'No Record Found'
            ], 422);
        }
    }

    public function get_student_address(Request $request)
    {
        $student = Student::where('email', $request->email)->first();
        if($student){
            return [
                'status' => 'success',
                'error' => null,
                'data' => [
                    'address'   => $student->address,
                    'city'      => $student->city,
                    'country'   => $student->country,
                    'zip_code'  => $student->pin_code,
                    'state'     => $student->state
                ]
            ];
        } else{
            return response([
                'status' => 'error',
                'error' => null,
                'data' => 'No Record Found'
            ], 422);
        }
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
     * @return string
     */
    public function generatePassword($request): string
    {
        $password = Str::random(8);
        Mail::to($request->email)->queue(
            new StudentPasswordGeneration([
                'full_name' => $request->full_name,
                'password' => $password,
                'email' => $request->email
            ])
        );
        return Hash::make($password);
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
                'date' => [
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
            if(!is_null($student->lms_id)){
                return [
                    'status' => 'success',
                    'lms_id' => $student->lms_id,
                    'message' => 'LMS ID FOUND!'
                ];
            } else{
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
        if($student){
            $student = Student::find($student->id);
            $student->lms_id = $request->lms_id;
            $student->save();

            if($student){
                return [
                    'status' => 'success',
                    'error' => null,
                    'message' => 'LMS ID Updated'
                ];
            } else{
                return [
                    'status' => 'error',
                    'error' => null,
                    'message' => 'LMS ID Not Updated'
                ];
            }
        } else{
            return response([
                'status' => 'error',
                'error' => null,
                'message' => 'No Record Found'
            ], 422);
        }
    }
}
