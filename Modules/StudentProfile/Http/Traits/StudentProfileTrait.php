<?php

namespace Modules\StudentProfile\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Country\Entities\Country;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\State\Entities\State;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Http\Requests\AddressRequest;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Throwable;

trait StudentProfileTrait
{
    private StudentProfileRepositoryInterface $studentProfileRepo;

    public function __construct(
        StudentProfileRepositoryInterface $studentProfileRepo
    ) {
        $this->studentProfileRepo = $studentProfileRepo;
    }

    /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getQuestionAnswer($answers)
    {
        $questions = $answers->map(function($ans){
            $q = EnrollmentQuestion::where('id', $ans->question_id)->first();

            return [
                'question' => $q->question,
                'answer'    => $ans->answer
            ];
        });
        return $questions;
    }

    public function getProfile()
    {
        $data = $this->studentProfileRepo->getProfile();
        if(count($data) > 0){
            $final_array = [];
            foreach($data as $value){
                $details = [
                    'fullname' => $value->full_name,
                    'reg_code' => $value->reg_code,
                    'status' => $value->status,
                    'student_email' => $value->email,
                    'student_mobile' => $value->phone
                ];
                array_push($final_array, $details);
            }
            $res = [
                'status' => 1,
                'data' => $final_array,
                'error'=> null
            ];
        }

        if(count($data) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Profile Not Found" 
            ];
        }
        return $res;
    }

    public function personal_info()
    {
        $data = $this->studentProfileRepo->getProfile(
            columns: ['id', 'image', 'full_name', 'email', 'phone', 'address', 'pin_code', 'city', 'state', 'country', 'gender', 'cv_title', 'id_image']
        );
        return $data;
        if(count($data) > 0){
            $final_array = [];
            foreach($data as $value){
                $details = [
                    'id'        => $value->id,
                    'image'     => $value->image,
                    'name'      => $value->full_name,
                    'email'     => $value->email,
                    'phone'     => $value->phone,
                    'address'   => $value->address,
                    'pincode'   => $value->pin_code,
                    'city'      => $value->city,
                    'state'     => $value->state,
                    'country'   => $value->country,
                    'gender'    => $value->gender,
                    'cv'        => $value->cv_title,
                    'Documents' => $value->id_image
                ];
                array_push($final_array, $details);
            }
            $res = [
                'status' => 'success',
                'data' => $final_array,
            ];
        }

        if(count($data) <= 0){
            $res = [
                'status' => 'error',
                'data' => [],
                'error'=> "Profile Not Found" 
            ];
        }
        return $res;
    }

    public function getEnrollFormData()
    {
        $data = EnrollmentQuestionAnswer::where('student_id', auth('student')->user()->id)->get();
        
        $question_answer = [];
        // check if logged in user has data
        if(count($data) > 0){
            foreach($data as $value){
                $question = EnrollmentQuestion::where('id', $value->question_id)->first();

                $qstn = [
                    'question' => $question->question,
                    'users_response' => $value->answer
                ];
                
                array_push($question_answer, $qstn);
            }
        }

        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::where('student_id', auth('student')->user()->id)->get();
        $know_about_lawsikho = [];
        $know_about_lawsikho_ids = [];
        foreach($kno_abt_ls as $kal){
            $question = KnowAboutLawsikhoQuestion::where('id', $kal->answer_id)->first();
            
            array_push($know_about_lawsikho, $question->question);
            array_push($know_about_lawsikho_ids, $question->id);
        }
        $student_info = Student::where('id', auth('student')->user()->id)->first();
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
            'zipcode' => '',
        ];
        $details = [
            $generate_student,
            'knwabtLawsikho' => $know_about_lawsikho,
            'qstnAns' => $question_answer
        ];
        $final_array = [
            'details' => $details,
            'responseCode' => 1 
        ];

        // final result
        $res = [
            'status' => 1,
            'data' => $final_array,
            'error'=> null
        ];

        return $res;
    }

    public function enrollment_form_details()
    {
        $data = EnrollmentQuestionAnswer::where('student_id', auth('student')->user()->id)->get();
        
        $question_answer = [];
        // check if logged in user has data
        if(count($data) > 0){
            foreach($data as $value){
                $question = EnrollmentQuestion::where('id', $value->question_id)->first();

                $qstn = [
                    'questionId'    => $question->id,
                    'question' => $question->question,
                    'answer' => $value->answer
                ];
                
                array_push($question_answer, $qstn);
            }
        }

        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::where('student_id', auth('student')->user()->id)->get();
        $know_about_lawsikho = [];
        $know_about_lawsikho_ids = [];
        foreach($kno_abt_ls as $kal){
            $question = KnowAboutLawsikhoQuestion::where('id', $kal->answer_id)->first();
            
            array_push($know_about_lawsikho, $question->question);
            array_push($know_about_lawsikho_ids, $question->id);
        }

        // final result
        if($question_answer){
            $res = [
                'status' => 'success',
                'data' => $question_answer,
            ];
        } else{
            $res = [
                'data' => null,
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

        if($logged_student){
            $res = [
                'data' => true,
                'error'=> null,
                'status' => 1,
            ];
        } else{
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

        foreach($countries as $data){
            array_push($country_array, $data->common_name);
        }
        
        if($countries){
            $res = [
                'data' => $country_array,
                'error'=> null,
                'status' => 1,
            ];
        } else{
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

        foreach($countries as $data){
            array_push($country_array, $data->common_name);
        }
        
        if($countries){
            $res = [
                'data' => $country_array,
                'status' => 'success',
            ];
        } else{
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

        foreach($states as $data){
            array_push($state_array, $data->name);
        }
        
        if($states){
            $res = [
                'data' => $state_array,
                'error'=> null,
                'status' => 1,
            ];
        } else{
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

        foreach($states as $data){
            array_push($state_array, $data->name);
        }
        
        if($states){
            $res = [
                'data' => $state_array,
                'status' => 'success',
            ];
        } else{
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

        $res = [
            'data' => true,
            'error' => null,
            'status' => 1
        ];
        return $res;
    }

    public function addressSave(AddressRequest $request)
    {
        $student = Student::find(auth('student')->user()->id);
        
        $student->address = $request->address;
        $student->country = $request->country;
        $student->city = $request->city;
        $student->state = $request->state ? $request->state : null;
        $student->pin_code = $request->pincode;
        $student->save();

        $res = [
            'message'   => 'Address submit successful',
            'status'    => 'success'
        ];
        return $res;
    }

    public function getUserForEnrollApi()
    {
        $data = $this->studentProfileRepo->getProfile();
        if(count($data) > 0){
            $final_array = [];
            $details = [];
            foreach($data as $value){
                $details = [
                    'fullname' => $value->full_name,
                    'id' => $value->id,
                    'student_mobile' => $value->phone,
                    'student_username' => $value->email
                ];
                // array_push($final_array, $details);
            }
            $res = [
                'status' => 1,
                'data' => $details,
                'error'=> null
            ];
        }

        if(count($data) <= 0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> "Profile Not Found" 
            ];
        }
        return $res;
    }

}
