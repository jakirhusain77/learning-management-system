<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mail;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\LawSikho\Http\Requests\StoreStudentRequest;
use Modules\LawSikho\Http\Resources\StudentResource;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Str;
use Throwable;

trait StudentTrait
{

    public function __construct(
        protected StudentRepositoryInterface $studentRepo,
        protected TagRepositoryInterface $tagRepo,
    ) {
    }

    /**
     * @param StoreStudentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function add_student(StoreStudentRequest $request) : JsonResponse
    {
        if(auth()->user()){
            $request->request->add(['created_by' => auth()->user()->id]);
        } else{
            $request->request->add(['created_by' => null]);
        }
        $email = Student::where('email', $request->email)->first();
        if($email){
            return apiResponse(
                [
                    'student' => $email
                ],
                'Student Exist',
                statusCode: 201
            );
        } else{
            if($request->full_name == null || $request->phone == null || $request->status == null){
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
                'reg_code' => $this->generateRegistrationCode(),
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->has('password')
                    ? Hash::make($request->password)
                    : $this->generatePassword($request),
                'status' => $request->status,
                'state' => $request->state,
                'city' => $request->city,
                'address' => $request->address,
                'pin_code' => $request->zipcode,
                'country' => $request->country,
                'date_of_birth' => $request->dob,
                'kanboard_id' => $request->kanboard_id ?? null,
                'forum_id' => $request->forum_id ?? null,
                'forum_pass' => $request->forum_pass ?? null,
                'forum_access_token' => $request->forum_access_token ?? null,
                'forum_token_time' => $request->forum_token_time ?? null,
                'created_by' => $request->created_by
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
     * @return string
     */
    public function generateRegistrationCode(): string
    {
        $lastStudent = $this->studentRepo->last(['id']);

        if ($lastStudent !== null) {
            return 'ST-WQ' . $lastStudent->id;
        }
        return 'ST-WQ-1000';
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
                'password' => $password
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
        if($student){
            $student_id = $student->id;
        } else{
            return [
                'status' => 2,
                'data' => "No Student Found",
                'error'=> null 
            ];
        }
        $if_filled = EnrollmentQuestionAnswer::where('student_id', $student_id)->get();
        if(count($if_filled) > 0){
            $res = [
                'status' => 1,
                'data' => "Filled Enrollment Form",
                'error'=> null 
            ];
        } else{
            $res = [
                'status' => 0,
                'data' => "Not Filled Enrollment Form" ,
                'error'=> null
            ];
        }
        return $res;
    }

    public function check_student(StoreStudentRequest $request)
    {
        $check = Student::where('email', $request->email)->first();

        if($check){
            return [
                'res' => 'Y',
                'message' => 'User Found'
            ];
        } else{
            return [
                'res' => 'N',
                'message' => 'User Not Found'
            ];
        }
    }

}
