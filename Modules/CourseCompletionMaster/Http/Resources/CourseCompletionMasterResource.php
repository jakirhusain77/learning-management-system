<?php

namespace Modules\CourseCompletionMaster\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Result\Http\Resources\ResultResource;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;

class CourseCompletionMasterResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by',
                    'enrollment_code',
                    'course_id',
                    'batch_id',
                    'status',
                    'bootcamp_id',
                    'course_activated',
                    'enrollment_code_created_at',
                    'course_expiry_date',
                    'course_plan_type_id',
                    'student_id',
                    'package_id',
                    'is_certified',
                    'certified_by',
                    'reference_package',
                    'certified_datetime',
                    'certificate_file',
                    'passing_criteria',
                    'is_passing_condition_added',
                    'request_for_certificate',
                    'subjective_passing_percent',
                    'written_passing_percent',
                    'completed',
                    'completed_at',
                    'mcq_completed',
                    'mcq_score',
                    'current_percent'
                ])
            ),
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone'
            ),
            'course' => $this->course->only('course_name'),
            'batch' => $this->batch->only('batch_date'),
            'mcq_valid'=> $this->mcqValid($this->passing_criteria) ?? 'N',
            'written_done_by_student' => app(CourseCompletionMasterController::class)->getWrittenDoneByStudent($this->student->id,$this->id),
            'subjective_done_by_student' =>  app(CourseCompletionMasterController::class)->getSubjectiDoneByStudent($this->student->id,$this->id),
            'written_out_of' => $this->writtenOutOf($this->passing_criteria) ?? 0,
            'written_pass_percent' => $this->PassPercent($this->passing_criteria) ?? 0,
            'subjective_out_of' => $this->subjectiveOutOf($this->passing_criteria) ?? 0,
            'subjective_pass_percent' => $this->PassPercent($this->passing_criteria) ?? 0,
        ];
    }

    private function mcqValid($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if(isset($criteria[0]['lms_mcq']) && $criteria[0]['lms_mcq'] == 'Y') {
            return 'Y';
        }
    }

    private function writtenOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if(isset($criteria[0]['totalWrittenAssignment']) && $criteria[0]['totalWrittenAssignment'] != '') {
            return $criteria[0]['totalWrittenAssignment'];
        }
    }

    private function PassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if(isset($criteria[0]['minTotalPassPercent']) && $criteria[0]['minTotalPassPercent'] != '') {
            return $criteria[0]['minTotalPassPercent'];
        }
    }

    private function subjectiveOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if(isset($criteria[0]['minSubjectiveAssignment']) && $criteria[0]['minSubjectiveAssignment'] != '') {
            return $criteria[0]['minSubjectiveAssignment'];
        }
    }

}
