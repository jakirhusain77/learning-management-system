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
        DB::transaction(function () use ($request){
            // table => 'class_csat_form'
            $class_csat_form = new ClassCSATForm();
            $class_csat_form->student_id = $request->student_id;
            $class_csat_form->class_date_relation_id = $request->class_date_relation_id;
            $class_csat_form->rating = $request->rating;
            $class_csat_form->comment = $request->comment;
            $class_csat_form->status = $request->status;
            $class_csat_form->other_opinion = $request->other_opinion ? $request->other_opinion : null;
            $class_csat_form->save();

            $class_csat_id = $class_csat_form->id;

            $reason_id = $request->reason_id;
            // $reason_id = explode(",", $request->reason_id);

            for($i=0;$i<count($reason_id);$i++){
                // table => 'class_csat_form_reason_maping'
                $classcsatformreasonmapping = new ClassCSATFormReasonMaping();
                $classcsatformreasonmapping->csat_id = $class_csat_id;
                $classcsatformreasonmapping->reason_id = $reason_id[$i];
                $classcsatformreasonmapping->save();
            }
        });

        return apiResponse([], 'Submitted');
    }

}
