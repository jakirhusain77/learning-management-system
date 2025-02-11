<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Log;
use Mail;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\LawSikho\Http\Requests\EnrollmentCodeRequest;
use Modules\LawSikho\Http\Requests\StoreStudentRequest;
use Modules\LawSikho\Http\Resources\StudentResource;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Modules\Webhook\Events\WebhookTriggered;
use Str;
use Throwable;

trait EnrollmentTrait
{

    // public function __construct(
    //     protected StudentRepositoryInterface $studentRepo,
    //     protected TagRepositoryInterface $tagRepo,
    // ) {
    // }

    public function store_enrollment_form(Request $request)
    {
        // dd($request->email);
        // return DB::transaction(function() use($request){
            // insert student data
            
            $student = Student::where('email', $request->email)->first();
            
            if($student){
                $gender = null;
                if($request->gender == 0){
                    $gender = "male";
                } elseif($request->gender == 1){
                    $gender = "female";
                } else{
                    $gender = "others";
                }
                $student = Student::find($student->id);
                $student->date_of_birth = $request->birthday ? date('Y-m-d', strtotime($request->birthday)) : null;
                $student->linked_in_link = $request->linkedin_profile ?? null;
                $student->father_name = $request->father_name ?? null;
                $student->gender = $gender;
                date_default_timezone_set("Asia/Kolkata");
                $student->enrollment_form_filled_at = date('Y-m-d H:i:s');
                $student->cv_title = $request->hidUserImageCV ? $request->hidUserImageCV : null;
                $student->id_image = $request->hidUserImageIdProof ? $request->hidUserImageIdProof : null;
                $student->image = $request->hidUserImage ? $request->hidUserImage : null;
                $student->save();
                $student_id = $student->id;
            } else{
                return response([
                    'status' => 'error',
                    'error' => null,
                    'data' => 'No Record Found'
                ], 422);
            }
            // know about lawsikho
            $know_about_lawsikho = $request->know_abt_lawsikho;
            if(count($know_about_lawsikho) > 0){
                foreach($know_about_lawsikho as $kalval){
                    $kal = new KnowAboutLawsikhoStudentAnswer();
                    $kal->student_id = $student_id;
                    $kal->answer_id = $kalval;
                    if($kalval == 12 || $kalval == 39){ // for Others
                        $kal->is_other = $request->other_abt_lawsikho;
                    }
                    $kal->save();
                }
            }
            $response = $request->response;
            // dd($response);
            $data = [];
            $number = '';
            $number2 = '';
            foreach($response as $key => $value){
                if(strpos($key, "resp_oth_") === false){
                    $question_number = (int)preg_replace("/resp_/", "", $key );
                    $answer_string = '';
                    $other_answer_string = null;
                    if(is_array($value)){
                        $answer_string = $response["resp_$question_number"];
                        if($answer_string != ''){

                            // check for resp_oth
                            if(in_array('Other', $value) || in_array('Others', $value)){
                                $other_answer_string_value = $response["resp_oth_$question_number"];
                                if($other_answer_string_value != ''){
                                    $other_answer_string = $other_answer_string_value;
                                }
                            }

                            $eqa = new EnrollmentQuestionAnswer();
                            $eqa->user_type = "student";
                            $eqa->student_id = $student_id;
                            $eqa->question_id = $question_number;
                            $eqa->answer = $value;
                            $eqa->is_other = $other_answer_string;
                            $eqa->save();
                        }
                        // if(in_array('Other', $value) || in_array('Others', $value)){
                        //     // $key = array_search('Other', $value);
                        //     $key2 = array_search('Others', $value);
                        //     // unset($value[$key]);
                        //     unset($value[$key2]);
                        //     // array_push($data, $value);

                        //     $answer_string = implode(",", $value);
                        //     $other_answer_string = $response[0]["resp_oth_$question_number"] ?? "";

                        //     $eqa = new EnrollmentQuestionAnswer();
                        //     $eqa->user_type = "student";
                        //     $eqa->student_id = $student_id;
                        //     $eqa->question_id = $question_number;
                        //     $eqa->answer = $answer_string;
                        //     $eqa->is_other = $other_answer_string;
                        //     $eqa->save();
                        //   }else{
                            // $other_answer_string = $response["resp_oth_$question_number"] ?? "";

                            // $eqa = new EnrollmentQuestionAnswer();
                            // $eqa->user_type = "student";
                            // $eqa->student_id = $student_id;
                            // $eqa->question_id = $question_number;
                            // $eqa->answer = $answer_string;
                            // $eqa->is_other = $other_answer_string;
                            // $eqa->save();
                        //   }
                    } else {
                        $number = (int)preg_replace("/resp_/", "", $key );
                        $answer_string = $response["resp_$question_number"] ?? null;
                        if($answer_string != ''){

                            // check for resp_oth
                            if((strpos($value, 'Other') !== false) || (strpos($value, 'Others') !== false)){
                                $other_answer_string_value = $response["resp_oth_$question_number"] ?? null;
                                if($other_answer_string_value != ''){
                                    $other_answer_string = $other_answer_string_value;
                                }
                            }

                            $eqa = new EnrollmentQuestionAnswer();
                            $eqa->user_type = "student";
                            $eqa->student_id = $student_id;
                            $eqa->question_id = $question_number;
                            $eqa->answer = explode(",",$value);
                            $eqa->is_other = $other_answer_string;
                            $eqa->save();
                        }

                    }
                    // array_push($data, [$key=>gettype($value)]);
                }
            }
            $this->triggerSubmitEnrollmentFormEvent($student,'Submit.Enrollmentform');
            return [
                'status' => 'success',
                'error' => null,
                'data' => 'Data Submitted'
            ];
        // });
        
    }

    public function generate_enrollment_code(EnrollmentCodeRequest $request)
    {
        return 'LS/' . $request->course_id .'/'. $request->batch_id .'/'. $request->ls_order_id;
    }

    public function check_enrollment(Request $request)
    {
        $request->validate([
            'course_id' => ['nullable', 'exists:course_batches,id'],
            'batch_id' => ['nullable', 'exists:course_batches,id'],
            'ls_order_id' => ['nullable', 'exists:enrollments,ls_order_id'],
            'email_id' => ['nullable', 'exists:students,email']
        ]);

        $student_id = Student::where('email', $request->email_id)->first();
        if($student_id){
            if($request->has('course_id') && $request->has('batch_id') && $student_id->id){
                $checkIfEnrollmentExist = Enrollment::query()
                                        ->where('course_id', $request->course_id)
                                        ->where('batch_id', $request->batch_id)
                                        ->where('student_id', $student_id->id)
                                        ->first();
                if($checkIfEnrollmentExist){
                    return response([
                        'status' => 'success',
                        'error' => null,
                        'message' => 'Found enrollment associated with these course, batch, & email',
                        'data' => 1
                    ], 200);
                }
                return response([
                    'status' => 'error',
                    'error' => null,
                    'message' => 'No enrollment is associated with these course, batch, email',
                    'data' => 0
                ], 422);
            }
        }
        

        if(!$request->has('course_id') && !$request->has('batch_id') && $request->has('ls_order_id')){
            $checkIfEnrollmentExist = Enrollment::query()
                                    ->where('ls_order_id', $request->ls_order_id)
                                    ->first();
            if($checkIfEnrollmentExist){
                return response([
                    'status' => 'success',
                    'error' => null,
                    'message' => 'Found enrollment associated with this ls order id',
                    'data' => 1
                ], 200);
            }
            return response([
                'status' => 'error',
                'error' => null,
                'message' => 'No enrollment is associated with this ls order id',
                'data' => 0
            ], 422);
        }

        return response([
            'status' => 'error',
            'error' => null,
            'message' => 'You have to pass essential values',
            'data' => 'You have to pass essential values'
        ], 422);
    }

    public function triggerSubmitEnrollmentFormEvent($student,$event)
    {
        // dd($packageCourses);
        // $packageName = Package::where('id',$request->package_id)->pluck('name')->implode(', ');
        // dd($packageName);
        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => "Enrollment Form Submitted",
            'actionDescription' =>  $student->full_name . " has filled Enrollment Form: ",
            'student' => $student,
            'enrollmentId' => " ",
            'timestamp' => now(),
            'display_json' => [
                "student_name" => $student->full_name
            ]
        ]));
    }
}
