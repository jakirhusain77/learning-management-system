<?php

namespace Modules\EvaluatorCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\EvaluatorCSAT\Http\Controllers\EvaluatorCSATController;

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
                Arr::except(parent::toArray($request), ['updated_at'])
            ),
            'batch' => $this->result->student_assignment->enrollment->batch
                ?->only('id', 'batch_date'),
            'course' => $this->result->student_assignment->enrollment->course
                ?->only('id', 'course_name'),
            'package' => $this->result->student_assignment->enrollment->package
                ?->only('id', 'name'),
            'assignment' => $this->result->student_assignment->assignment
                ?->only('id', 'assignment_code'),
            'student' => $this->student?->only('id', 'full_name'),
            'evaluator' => $this->evaluator?->only('id', 'full_name'),
            'question' => app(
                EvaluatorCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating),
            'reasons' => EvaluatorCSATFormReasonMapingReasource::collection(
                $this->evaluatorCSATFormReasonMaping
            ),
            'assignment_id' => $this->getAssignment($this->result),
            'submitted_date' => $this->getDate($this->result),
            'student_email' => $this->getStudent($this->student)
        ];
    }

    // get student email
    private function getStudent($student){
        return $student->email;
    }

    // get submitted date
    private function getDate($result){
        return $result->submitted_date;
    }

    // get assignment id
    private function getAssignment($result){
        return $result->assignment_id;
    }
}
