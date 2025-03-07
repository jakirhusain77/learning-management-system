<?php

namespace Modules\EvaluatorCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Enrollment\Entities\Enrollment;
use Modules\EvaluatorCSAT\Http\Controllers\EvaluatorCSATController;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;

class EvaluatorCSATFormResource extends JsonResource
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
                Arr::only(parent::toArray($request), ['rating', 'other_option', 'comment', 'status'])
            ),
            'batch' => $this->result?->student_assignment?->enrollment?->batch
                ?->only('id', 'batch_date'),
            'course' => $this->result?->student_assignment?->enrollment?->course
                ?->only('id', 'course_name'),
            'package' => $this->result?->student_assignment?->enrollment?->package
                ?->only('id', 'name'),
            // 'assignment' => $this->result->student_assignment->assignment
            //     ?->only('id', 'assignment_code'),
            // 'student' => $this->student?->only('full_name', 'email'),
            'student' => [
                'full_name' => $this->student?->full_name,
                'email' => $this->student?->email,
                'country_code' => $this->student?->countryRelation?->phone_code,
                'phone' => $this->student?->phone,
            ],
            'evaluator' => $this->evaluator?->only('id', 'full_name'),
            'question' => app(
                EvaluatorCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating),
            // 'reasons' => EvaluatorCSATFormReasonMapingReasource::collection(
            //     $this->evaluatorCSATFormReasonMaping
            // ),
            'reasons' => $this->getReason(
                $this->evaluatorCSATFormReasonMaping
            ),
            'assignment_id' => $this->getAssignment($this->result),
            'submitted_date' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            'bootcamp' => $this->getBootcamp($this->result?->student_assignment?->enrollment),
            'edmingle_batch_name' => $this->result?->student_assignment?->enrollment?->edmingleBatch?->edmingle_batch_name
            // 'submitted_date' => $this->getDate($this->result),
        ];
    }

    private function getBootcamp($enrollment){
       if($enrollment && $enrollment?->id){
            $data = Enrollment::where('id', $enrollment->id)->select(['bootcamp_id', 'bootcamp_name'])->first();
            if($data->bootcamp_id != 0 || $data->bootcamp_id != null){
                return $data;
            } else{
                return null;
            }
       }

       return null;
    }

    // get submitted date
    private function getDate($result){
        return $result->submitted_date;
    }

    // get assignment id
    private function getAssignment($result){
        return $result?->assignment_id;
    }

    private function getReason($evaluatorCSATFormReasonMaping){
        $final_result = [];
        foreach($evaluatorCSATFormReasonMaping as $value){
            $reasons = EvaluatorCSATFormReason::where('id', $value->reason_id)->first();
            array_push($final_result, [
                'id' => $reasons->id,
                'question' => $reasons->question
            ]);
        }
        return $final_result;
    }
}
