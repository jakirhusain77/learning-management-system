<?php

namespace Modules\StudentProfile\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Country\Entities\Country;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\State\Entities\State;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Emails\AddressUpdated;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Http\Requests\AddressRequest;
use Modules\StudentProfile\Http\Requests\PersonalInformationRequest;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use App\Models\EdmingleCountry;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Http;
use Modules\Student\Http\Traits\StudentTrait;
use Modules\Webhook\Events\WebhookTriggered;

trait StudentProfileTrait
{
    use StudentTrait;
    private StudentProfileRepositoryInterface $studentProfileRepo;

    public function __construct(
        StudentProfileRepositoryInterface $studentProfileRepo
    ) {
        $this->studentProfileRepo = $studentProfileRepo;
    }

    /**
     * @param $answers
     * @return mixed
     */
    public function getQuestionAnswer($answers): mixed
    {
        return $answers->map(function ($ans) {
            $q = EnrollmentQuestion::where('id', $ans->question_id)->first();

            return ['question' => $q->question, 'answer' => $ans->answer];
        });
    }

    /**
     * @return JsonResponse
     */
    public function personal_info(): JsonResponse
    {
        $student = auth('student')->user();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $student?->id,
                'image' =>
                $student?->image ??
                    'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
                'name' => $student?->full_name,
                'email' => $student?->email,
                'regCode' => $student?->reg_code,
                'phone' => $student?->phone,
                'linkedin_link' => $student?->linked_in_link,
                'address' => $student?->address,
                'pincode' => $student?->pin_code,
                'city' => $student?->city,
                'state' => $student?->state,
                'country' => $student?->country,
                'country_code' => $student->countryRelation?->only('id', 'name', 'phone_code'),
                'gender' => $student?->gender,
                'cv' => $student?->cv_title,
                'Documents' => $student?->id_image
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function getEnrollFormData(): JsonResponse
    {
        $data = EnrollmentQuestionAnswer::query()
            ->where('student_id', auth('student')->user()->id)
            ->with(['question'])
            ->get();

        $question_answer = [];
        // check if logged in user has data
        foreach ($data as $value) {
            $question_answer[] = [
                'question' => $value->question->question,
                'users_response' => $value->answer
            ];
        }

        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::query()
            ->where('student_id', auth('student')->user()->id)
            ->with(['question'])
            ->get();

        $know_about_lawsikho = [];
        $know_about_lawsikho_ids = [];

        foreach ($kno_abt_ls as $kal) {
            $know_about_lawsikho[] = $kal->question->question;
            $know_about_lawsikho_ids[] = $kal->question->id;
        }
        $student_info = Student::query()
            ->where('id', auth('student')->user()->id)
            ->first();

        if (!empty($student_info)) {
            $generate_student = [
                'address' => $student_info->address,
                'birthday' => $student_info->date_of_birth,
                'city' => $student_info->city,
                'country' => $student_info->country,
                'cv_title' => $student_info->cv_title,
                'enrollform_data' => '',
                'enrollmentform_id' => '',
                'father' => $student_info->father_name,
                'gender' => '',
                'id_image' => $student_info->id_image,
                'image' => $student_info->image,
                'know_abt_lawsikho' => json_encode($know_about_lawsikho_ids),
                'linkedin_profile' => $student_info->linked_in_link,
                'other_abt_lawsikho' => '',
                'state' => $student_info->state,
                'zipcode' => ''
            ];

            $details = [
                $generate_student,
                'knwabtLawsikho' => $know_about_lawsikho,
                'qstnAns' => $question_answer
            ];
        }

        // final result
        return response()->json([
            'status' => 1,
            'data' => ['details' => $details ?? [], 'responseCode' => 1],
            'error' => null
        ]);
    }

    /**
     * @return array
     */
    public function enrollment_form_details()
    {
        $data = EnrollmentQuestionAnswer::where(
            'student_id',
            auth('student')->user()->id
        )->with('question')->get();

        $question_answer = [];
        /******************************************************** */
        /**********************   Get and Set Know About Lawsikho  ****/
        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::where(
            'student_id',
            auth('student')->user()->id
        )->get();
        $know_about_lawsikho = [];
        //$know_about_lawsikho_ids = []; // Do Not need this
        foreach ($kno_abt_ls as $kal) {
            $question = KnowAboutLawsikhoQuestion::where(
                'id',
                $kal->answer_id
            )->first();

            if ($question->question == 'Other') {
                array_push($know_about_lawsikho, $kal->is_other);
            } else {
                array_push($know_about_lawsikho, $question->question);
            }
        }
        $qstn = [
            'questionId' => 0,
            'question' => 'How did you come to know about Lawsikho?',
            'answer' => $know_about_lawsikho
        ];
        array_push($question_answer, $qstn);
        /**************************************************** */

        // check if logged in user has data
        if (count($data) > 0) {
            foreach ($data as $value) {
                if ($value->is_other) {
                    $array = $value->answer;
                    $newValue = $value->is_other;
                    $array = array_map(function ($item) use ($newValue) {
                        return $item === 'Other' ? $newValue : $item;
                    }, $array);

                    $value->answer = $array;
                }

                $question = $value->question;
                $qstn = [
                    'questionId' => $question->id,
                    'question' => $question->question,
                    'answer' => $value->answer,
                    'is_other' => $value->is_other
                ];

                array_push($question_answer, $qstn);
            }
        }

        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::where(
            'student_id',
            auth('student')->user()->id
        )->get();
        $know_about_lawsikho = [];
        $know_about_lawsikho_ids = [];
        foreach ($kno_abt_ls as $kal) {
            $question = KnowAboutLawsikhoQuestion::where(
                'id',
                $kal->answer_id
            )->first();

            array_push($know_about_lawsikho, $question->question);
            array_push($know_about_lawsikho_ids, $question->id);
        }

        // final result
        if ($question_answer) {
            $res = ['status' => 'success', 'data' => $question_answer];
        } else {
            $res = [
                'data' => [],
                'error' => 'No Data Found',
                'status' => 'error'
            ];
        }

        return $res;
    }

    public function getIfAddress()
    {
        $logged_student = Student::where([
            'address' => null,
            'pin_code' => null,
            'country' => null,
            'city' => null,
            'state' => null,
            'id' => auth('student')->user()->id
        ])->first();

        if ($logged_student) {
            $res = ['data' => true, 'error' => null, 'status' => 1];
        } else {
            $res = [
                'data' => null,
                'error' => 'Address filled up',
                'status' => 1
            ];
        }
        return $res;
    }

    public function getAllCountry()
    {
        $countries = Country::all();

        $country_array = [];

        foreach ($countries as $data) {
            array_push($country_array, $data->common_name);
        }

        if ($countries) {
            $res = ['data' => $country_array, 'error' => null, 'status' => 1];
        } else {
            $res = [
                'data' => null,
                'error' => 'No Countries Found',
                'status' => 1
            ];
        }
        return $res;
    }

    public function get_countries()
    {
        $countries = Country::all();

        $country_array = [];

        foreach ($countries as $data) {
            array_push($country_array, $data->common_name);
        }

        if ($countries) {
            $res = ['status' => 'success', 'data' => $country_array];
        } else {
            $res = [
                'data' => null,
                'error' => 'No Countries Found',
                'status' => 'error'
            ];
        }
        return $res;
    }

    public function getAllState()
    {
        $states = State::all();

        $state_array = [];

        foreach ($states as $data) {
            array_push($state_array, $data->name);
        }

        if ($states) {
            $res = ['data' => $state_array, 'error' => null, 'status' => 1];
        } else {
            $res = [
                'data' => null,
                'error' => 'No States Found',
                'status' => 1
            ];
        }
        return $res;
    }

    public function get_states()
    {
        $states = State::all();

        $state_array = [];

        foreach ($states as $data) {
            array_push($state_array, $data->name);
        }

        if ($states) {
            $res = ['status' => 'success', 'data' => $state_array];
        } else {
            $res = [
                'data' => null,
                'error' => 'No States Found',
                'status' => 'error'
            ];
        }
        return $res;
    }

    public function saveAddress(Request $request)
    {
        $student = Student::find(auth('student')->user()->id);

        $student->address = $request->address;
        $student->country = $request->country;
        $student->city = $request->city;
        $student->state = $request->state ? $request->state : null;
        $student->pin_code = $request->zipcode;
        $student->save();

        $res = ['data' => true, 'error' => null, 'status' => 1];
        return $res;
    }

    public function addressSave(AddressRequest $request)
    {
        $student = Student::find(auth('student')->user()->id);
        // Update LMS if necessary
        $this->updateLms($student, $request);

        // Log activity
        $this->logActivity($student, $request);

        // Update student record
        $this->updateStudentRecord($student, $request);

        return ['message' => 'Address submit successful', 'status' => 'success'];
    }

    private function updateLms(Student $student, AddressRequest $request)
    {
        if ($student->lms_id !== null) {
            $country = Country::find($request->country_id);
            $edmingleCountry = $country ?
                EdmingleCountry::where('dial_code', '+' . $country->phone_code)->first() :
                EdmingleCountry::where('dial_code', '+91')->first();

            try {
                $response = Http::withHeaders([
                    'apikey' => env('EDMINGLE_API_KEY'),
                    'ORGID' => env('EDMINGLE_API_ORGID'),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ])->withOptions([
                    'verify' => false,
                    'allow_redirects' => true
                ])->post(env('EDMINGLE_API_ENDPOINT') . 'organization/students/' . $student->lms_id, [
                    'JSONString' => json_encode([
                        "email" => $student->email,
                        "contact_number" => $request->phone,
                        "contact_number_country_id" => $edmingleCountry?->country_code_id
                    ]),
                ]);

                $responseBody = $response->body();
            } catch (RequestException $e) {
                // Log the exception
                if (app()->bound('sentry')) {
                    app('sentry')->captureException($e);
                }

                // Get the response from the exception
                $response = $e->getResponse();

                // Check if the response exists and the status code is 1062 (Duplicate entry)
                if ($response && $response->getStatusCode() === 1062) {
                    // Return a response indicating that the email is already taken
                    return response()->json([
                        'error' => 'This email is already taken.',
                    ], 422);
                } else {
                    // Return a generic error message
                    return response()->json([
                        'error' => 'Please try again later. We are facing a problem updating in Edmingle.',
                    ], 422);
                }
            }
        }
    }

    private function logActivity(Student $student, AddressRequest $request)
    {
        activity()
            ->on($student)
            ->by($student)
            ->withProperties([
                'phone' => $student->phone,
                'address' => $student->address,
                'country' => $student->country,
                'country_id' => $student->country_id,
                'state' => $request->state ? $request->state : null,
                'city' => $student->city,
                'pin_code' => $student->pincode
            ])
            ->event('Student profile updated')
            ->log('Student information edited by student himself.');
    }

    private function updateStudentRecord(Student $student, AddressRequest $request)
    {
        $student->address = $request->address;
        $student->country = $request->country;
        $student->phone = $request->phone;
        $student->country_id = $request->country_id;
        $student->city = $request->city;
        $student->state = $request->state ? $request->state : null;
        $student->pin_code = $request->pincode;
        $student->save();
    }


    /**
     * @param PersonalInformationRequest $request
     * @return mixed
     */
    public function savePersonalInformation(
        PersonalInformationRequest $request
    ): mixed {
        $student = auth('student')->user();
        if (!$student) {
            return response()->json([
                'message' => 'Profile not updated',
                'status' => 'error'
            ]);
        }

        if ($request->hasFile('profileImage')) {
            $file = $request->file('profileImage');

            $filename =
                time() .
                uniqid('pic', true) .
                $student?->id .
                '.' .
                $file->getClientOriginalExtension();

            $file->storeAs('uploads/students/profile/pic', $filename, 's3');

            $student->image = Storage::disk('s3')->url(
                "uploads/students/profile/pic/{$filename}"
            );
        }

        // CV
        if ($request->hasFile('cv')) {
            $file = $request->file('cv');

            $filename =
                time() .
                uniqid('pic', true) .
                $student?->id .
                '.' .
                $file->getClientOriginalExtension();

            $file->storeAs('uploads/students/profile/cv', $filename, 's3');

            $student->cv_title = Storage::disk('s3')->url(
                "uploads/students/profile/cv/{$filename}"
            );
        }

        // ID PROOF
        if ($request->hasFile('id_proof')) {
            $file = $request->file('id_proof');

            $filename =
                time() .
                uniqid('pic', true) .
                $student?->id .
                '.' .
                $file->getClientOriginalExtension();

            $file->storeAs(
                'uploads/students/profile/id_proof',
                $filename,
                's3'
            );

            $student->id_image = Storage::disk('s3')->url(
                "uploads/students/profile/id_proof/{$filename}"
            );
        }

        // SEND MAIL IF ADDRESS CHANGED TO SPECIFIC USERS
        $this->checkIfAddressChangedMail($student, $request);

        /** Update LMS */
        if ($student->lms_id !== null) {
            $country = Country::find($request->country_id);
            if ($country) {
                $edmingleCountry = EdmingleCountry::where('dial_code', '+' . $country->phone_code)->first();
            } else {
                $edmingleCountry = EdmingleCountry::where('dial_code', '+91')->first();
            }

            $client = new Client();
            $responseBody = null;
            try {
                $response = $client->request('POST', env('EDMINGLE_API_ENDPOINT') . 'organization/students/' . $student->lms_id, [
                    'headers' => [
                        'apikey' => env('EDMINGLE_API_KEY'),
                        'ORGID' => env('EDMINGLE_API_ORGID'),
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        'JSONString' => json_encode([
                            "email" => $student->email,
                            "name" => $request->name,
                            "contact_number" => $request->phone,
                            "contact_number_country_id" => $edmingleCountry->country_code_id
                        ]),
                    ],
                    'verify' => false,
                    'allow_redirects' => true
                ]);
                $responseBody = $response->getBody()->getContents();
            } catch (\Exception $e) {
                if (app()->bound('sentry')) {
                    app('sentry')->captureException($e);
                }
                return apiResponse(
                    [],
                    'Please try after sometime. We are faceing problem to update in Edmingle: ' . getEdmingleMessasge($e->getMessage()),
                    'error',
                    422
                );
            }
        }

        if ($request->has('state')) {
            $student->update(['state' => $request->state]);
        }
        // Student Record Update
        $student->update([
            'full_name' => $request->name,
            'phone' => $request->phone,
            'address' => $request->address,
            'country' => $request->country,
            'country_id' => $request->country_id,
            'city' => $request->city,
            'pin_code' => $request->pincode
        ]);

        activity()
            ->on($student)
            ->by($student)
            ->withProperties([
                'name' => $student->full_name,
                'phone' => $student->phone,
                'address' => $student->address,
                'country' => $student->country,
                'country_id' => $student->country_id,
                'city' => $student->city,
                'pin_code' => $student->pincode
            ])
            ->event('Student profile updated')
            ->log('Student Profile updated by student himself.');

        // update student profile at lawsikho side
        $this->updateLawsikhoProfile($student, $request, 1);

        $this->updateRevenueProfile($student, $request, 1);
        $this->triggerProfileUpdateEvent($request,$student, 'Profile.Update.AP');

        
        /**** Update LMS */
        return response()->json([
            'message' => 'Profile updated successful',
            'status' => 'success'
        ]);
    }

    private function checkIFAddressChangedMail($student, $request)
    {
        $changedArray = [];
        if ($student->address != $request->address) {
            array_push($changedArray, [
                'address' => [
                    'old_address' => $student->address,
                    'new_address' => $request->address
                ]
            ]);
        }
        if ($request->has('state')) {
            if ($student->state != $request->state) {
                array_push($changedArray, [
                    'state' => [
                        'old_state' => $student->state,
                        'new_state' => $request->state
                    ]
                ]);
            }
        }
        if ($student->pin_code != $request->pincode) {
            array_push($changedArray, [
                'pin_code' => [
                    'old_pin_code' => $student->pin_code,
                    'new_pin_code' => $request->pincode
                ]
            ]);
        }
        if ($student->city != $request->city) {
            array_push($changedArray, [
                'city' => [
                    'old_city' => $student->city,
                    'new_city' => $request->city
                ]
            ]);
        }
        if ($student->country != $request->country) {
            array_push($changedArray, [
                'country' => [
                    'old_country' => $student->country,
                    'new_country' => $request->country
                ]
            ]);
        }
        if (count($changedArray) > 0) {
            Mail::to([
                'dipanjan@lawsikho.in',
                'sudeep@ipleaders.in',
                'bipul@lawsikho.in'
            ])->send(new AddressUpdated($changedArray, $student));
        }
        return 0;
    }

    public function getUserForEnrollApi()
    {
        $data = $this->studentProfileRepo->getProfile();
        if (count($data) > 0) {
            $final_array = [];
            $details = [];
            foreach ($data as $value) {
                $details = [
                    'fullname' => $value->full_name,
                    'id' => $value->id,
                    'student_mobile' => $value->phone,
                    'student_username' => $value->email
                ];
                // array_push($final_array, $details);
            }
            $res = ['status' => 1, 'data' => $details, 'error' => null];
        }

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Profile Not Found'
            ];
        }
        return $res;
    }

    public function getProfile()
    {
        $data = $this->studentProfileRepo->getProfile();
        if (count($data) > 0) {
            $final_array = [];
            foreach ($data as $value) {
                $details = [
                    'fullname' => $value->full_name,
                    'reg_code' => $value->reg_code,
                    'status' => $value->status,
                    'student_email' => $value->email,
                    'student_mobile' => $value->phone
                ];
                array_push($final_array, $details);
            }
            $res = ['status' => 1, 'data' => $final_array, 'error' => null];
        }

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Profile Not Found'
            ];
        }
        return $res;
    }


    public function get_country_code()
    {
        $countries = Country::select('id', 'common_name', 'phone_code')->get();
        if ($countries) {
            $res = ['status' => 'success', 'data' => $countries];
        } else {
            $res = [
                'data' => null,
                'error' => 'No Countries Found',
                'status' => 'error'
            ];
        }
        return $res;
    }

    public function triggerProfileUpdateEvent($request,$student,$event)
    {
        // dd($enrollment->course_id);
        $updatedData = array_filter($request->all(), function ($value, $key) use ($student) {
            return isset($student[$key]) && $student[$key] !== $value;
        }, ARRAY_FILTER_USE_BOTH);
        foreach ($updatedData as $key => $value) {
            $updatedArray[$key] = $value;
        }
        // dd($updatedArray);
        event(new WebhookTriggered($event, [
            'type' => 'ap_profile_update',
            'actionType' => $event,
            'actionDescription' => "Student Profile Updated with Updated data: " . json_encode($updatedArray),
            'student' => $student,
            'enrollmentId' => " ",
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $assignment->assignment_type,
                "exercise" => $assignment->number_of_exercises
            ]
        ]));
    }
}
