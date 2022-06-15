<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassParticipants;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\StudentFrontendEnrollment\Http\Resources\ClassCsatCheckResourse;
use Modules\StudentFrontendEnrollment\Http\Resources\ClassCSATResource;

trait ClassCSATTrait
{

    // private StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo;

    // public function __construct(
    //     StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo
    // )
    // {
    //     $this->stdFrnEnrRepo = $stdFrnEnrRepo;
    // }

    private function getResult(){
        $check = ClassOccurranceDate::query()
                    ->whereRelation(
                        'classParticipants',
                        fn(Builder $builder) => $builder
                        ->where(
                            'class_occurrance_date_id',
                            1
                        )
                        ->where(
                            'student_id',
                            auth('student')->user()->id
                        )
                    )
                    ->get();
        return $check;
    }

    public function check_eligibilty($param)
    {
        $classOccurrenceId = base64_decode($param);

        $classData = Classes::query()
                    ->whereRelation(
                        'classOccurranceDate',
                        'id',
                        $classOccurrenceId
                    )
                    ->where('status',Classes::ONN)
                    ->first();
        
        if($classData){
            $participants = ClassParticipants::query()
                        ->whereRelation(
                            'classes',
                            'id',
                            $classData['id']
                        )
                        ->where('student_id',auth()->user()->id)
                        ->count();
                        
            if(!$participants){
                $ret_var['className'] = $classData['class_name'];
                $ret_var['msg'] = "You do not belong to this class";
                return array(
                    "status" => 1,
                    "data" => $ret_var,
                    "error" => "Error"
                );
            }

            $csat_check = ClassCSATForm::query()
                        ->where('student_id',auth()->user()->id)
                        ->where('class_date_relation_id',$classOccurrenceId)
                        ->count();
            if($csat_check){
                $ret_var['className'] = $classData['class_name'];
                $ret_var['msg'] = "Already Submitted";
                return array(
                    "status" => 1,
                    "data" => $ret_var,
                    "error" => "Error"
                );
            }

            $fetch_data = Classes::query()
                        ->whereRelation(
                            'classOccurranceDate',
                            'id',
                            $classOccurrenceId
                        )
                        ->whereRelation(
                            'classParticipants',
                            'student_id',
                            auth()->user()->id
                        )
                        ->first();
            $final_data = ClassCsatCheckResourse::make($fetch_data);
            $final_data['fullname'] = auth()->user()->full_name;
            $final_data['student_email'] = auth()->user()->email;
            $final_data['class_mapping_id'] = $classOccurrenceId;
            if($final_data){
                return array(
                    "status" => 1,
                    "data" => [$final_data],
                    "error" => null
                );
            }
        }


        return array(
            "status" => 1,
            "data" => [],
            "error" => "Sorry!!! Some Error Occured"
        );

    }

    
    public function questions($parent_id)
    {
        $parent =
        $parent_id == 1 || $parent_id == 2
            ? 1
            : ($parent_id == 4 || $parent_id == 5
                ? 26
                : 12);

        $res['data'] = ClassCSATFormReason::query()
            ->select('id', 'question as resp')
            ->where('parent_id', $parent)
            ->get();

        $res['question'][] = ClassCSATFormReason::query()
            ->where('id', $parent)
            ->first();
        $res['error'] = null;
        $res['status'] = 1;
        return $res;
    }

    public function submit_class_csat(Request $request)
    {
        // $mapId = base64Decode($details['classDateRelId']);
        // $cond = " AND class_date_relation_id = '$mapId' AND student_id = '$stuId'";
        // if($this->CI->class_csat_form_model->count_all_cond($cond) == 0) {
        //     $addArr = [
        //         'student_id' => $stuId,
        //         'class_id' => $details['class_id'],
        //         'class_date_relation_id' => $mapId,
        //         'rating' => $details['rating'],
        //         'other_option' => $details['otherComment'] ? $details['otherComment'] : null,
        //         'comment' => $details['details'],
        //         'created_at' => date('Y-m-d h:i:s', time()),
        //     ];
        //     $addId = $this->CI->class_csat_form_model->add($addArr);

            
        //     foreach($details['reason'] as $key => $val) {
        //         $this->CI->class_csat_form_reason_maping_model->add([
        //             'csat_id' => $addId,
        //             'reason_id' => $val
        //         ]);
        //     }
        //     $this->CI->classes_participants_model->edit_cond([
        //         'filled_up_csat' => 'Y'
        //     ], "AND student_id = '$stuId' AND timeMappingId = '$mapId'");

        //     return true;
        // } else {
        //     return false;
        // }
        
       $data = DB::transaction(function () use ($request){
            // table => 'class_csat_form'
            $class_csat_form = new ClassCSATForm();
            $class_csat_form->student_id = auth()->user()->id;
            $class_csat_form->class_date_relation_id = base64_decode($request->classDateRelId);
            $class_csat_form->rating = $request->rating;
            $class_csat_form->comment = $request->details;
            $class_csat_form->status = 1;
            $class_csat_form->other_opinion = $request->otherComment ? $request->otherComment : null;
            $class_csat_form->save();

            $class_csat_id = $class_csat_form->id;

            $reason_id = $request->reason;
            // $reason_id = explode(",", $request->reason_id);

            for($i=0;$i<count($reason_id);$i++){
                // table => 'class_csat_form_reason_maping'
                $classcsatformreasonmapping = new ClassCSATFormReasonMaping();
                $classcsatformreasonmapping->csat_id = $class_csat_id;
                $classcsatformreasonmapping->reason_id = $reason_id[$i];
                $classcsatformreasonmapping->save();
            }

            // $participants_data = ClassParticipants::find

            return $class_csat_form->id;
        });

        if($data){
            return array(
                "status" => 1,
                "data" => 'successful',
                "error" => null
            );
        }
        return array(
            "status" => 1,
            "data" => 'Unsuccessful',
            "error" => null
        );
    }

}
