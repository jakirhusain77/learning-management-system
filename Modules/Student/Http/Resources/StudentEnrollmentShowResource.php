<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

class StudentEnrollmentShowResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'updated_at',
                    'deleted_at',
                    'updated_by',
                    'student_id',
                    'course_id',
                    'batch_id',
                    'package_id',
                    'created_by',
                    'reference_package'
                ])
            ),
            'course' => [
                'id' => $this->course->id,
                'course_name' => $this->course->course_name,
                'image' => $this->course->image_path ? $this->course->image_path :
                    'https://images.unsplash.com/photo-1452421822248-d4c2b47f0c81?crop=entropy&cs=tinysrgb&fm=jpg&ixlib=rb-1.2.1&q=80&raw_url=true&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1374'
            ],
            'package' => $this->package?->only('id', 'name'),
            'type' => $this->package ? 'Package' : 'Standard',
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('id', 'batch_date'),
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone'
            ),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),

            'mcq_valid' => $this->mcqValid($this->passing_criteria) ?? 'N',

            // 'total_exercise' => $this->totalExcercise($this->studentAssignments),
            // 'written_done_by_student' => $this->totalWittenExercisesCompleted($this->student_id, $this->id,$this->bootcamp_id),
            // 'subjective_done_by_student' => app(
            //     CourseCompletionMasterController::class
            // )->getSubjectiDoneByStudent($this->student->id, $this->id),
            // 'written_out_of' =>
            //     $this->totalWrittenExcercise($this->studentAssignments) ?? 0,
            // 'subjective_out_of' =>
            //     $this->totalSubjectiveExcercise($this->studentAssignments) ?? 0,

            /** Static Data */
            'total_exercise' => 20,
            'written_done_by_student' => 5,
            'subjective_done_by_student' => 5,
            'written_out_of' =>10,
            'subjective_out_of' =>10,



            // // app(
            // //     CourseCompletionMasterController::class
            // // )->getWrittenDoneByStudent($this->student->id, $this->id) +
            // // app(
            // //     CourseCompletionMasterController::class
            // // )->getSubjectiDoneByStudent($this->student->id, $this->id),

            // // 'written_done_by_student' => app(
            // //     CourseCompletionMasterController::class
            // // )->getWrittenDoneByStudent($this->student->id, $this->id),

            
            // // 'written_out_of' =>
            // //     $this->writtenOutOf($this->passing_criteria) ?? 0,
            
            'written_pass_percent' =>
                $this->PassPercent($this->passing_criteria) ?? 0,
            // 'subjective_out_of' =>
            //     $this->subjectiveOutOf($this->passing_criteria) ?? 0,
            
            'subjective_pass_percent' =>
                $this->PassPercent($this->passing_criteria) ?? 0,
            'submission_percentage' => $this->submissionPercentage(
                $this->passing_criteria,
                $this->student->id,
                $this->id
            ),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    private function totalSubjectiveExcercise($studentAssignments)
    {
        $data = 0;
        foreach($studentAssignments as $val){
            $fetch = Assignment::query()
                ->where('id',$val['assignment_id'])
                ->where('assignment_type', Assignment::TYPE_SUBJECTIVE)
                ->count();
            if($fetch){
                $data += $val['number_of_exercises'];
            }
        }       
        return $data;
    }

    private function totalExcercise($studentAssignments)
    {
        $data = 0;
        foreach($studentAssignments as $val){            
                $data += $val['number_of_exercises'];
        }      
        return $data;
    }

    private function totalWrittenExcercise($studentAssignments)
    {
        $data = 0;
        foreach($studentAssignments as $val){
            $fetch = Assignment::query()
                ->where('id',$val['assignment_id'])
                ->where('assignment_type', Assignment::TYPE_WRITTEN)
                ->count();
            if($fetch){
                $data += $val['number_of_exercises'];
            }
        }       

        return $data;
    }


    private function totalWittenExercisesCompleted($student_id, $enrollment_id, $bootcamp_id)
    {
        $data = 0;
        if($bootcamp_id !== null){
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent($student_id, $enrollment_id, $bootcamp_id);
        
            return $data;
        }
        
        $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent($student_id, $enrollment_id) ;

        return $data;
    }

    private function mcqValid($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (isset($criteria[0]['lms_mcq']) && $criteria[0]['lms_mcq'] == 'Y') {
            return 'Y';
        }
    }

    private function writtenOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['totalWrittenAssignment']) &&
            $criteria[0]['totalWrittenAssignment'] != ''
        ) {
            return $criteria[0]['totalWrittenAssignment'];
        }
    }

    private function PassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minTotalPassPercent']) &&
            $criteria[0]['minTotalPassPercent'] != ''
        ) {
            return $criteria[0]['minTotalPassPercent'];
        }
    }

    private function subjectiveOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minSubjectiveAssignment']) &&
            $criteria[0]['minSubjectiveAssignment'] != ''
        ) {
            return $criteria[0]['minSubjectiveAssignment'];
        }
    }

    private function submissionPercentage(
        $passing_criteria = null,
        $student_id,
        $id
    ) {
        $totalExercise =
            ($this->writtenOutOf($passing_criteria) ?? 0) +
            ($this->subjectiveOutOf($passing_criteria) ?? 0);
        $total_done =
            app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent($student_id, $id) +
            app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent($student_id, $id);
        $calPer = 0;
        if ($total_done > 0 && $totalExercise > 0) {
            $calPer = ($total_done / $totalExercise) * 100;
        }
        return number_format($calPer, 2);
    }
}
