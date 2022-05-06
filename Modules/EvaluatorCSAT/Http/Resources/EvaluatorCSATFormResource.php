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
                Arr::except(parent::toArray($request), [
                    'updated_at'
                ])
            ),
            'batch'         => $this->result->student_assignment->enrollment->batch->only('batch_date'),
            'course'        => $this->result->student_assignment->enrollment->course->only('course_name'),
            'package'       => $this->result->student_assignment->enrollment->package->only('name'),
            'assignment'    => $this->result->student_assignment->assignment->only('assignment_code'),
            'student'       => $this->student->only('full_name'),
            'evaluator'     => $this->evaluator->only('full_name'),
            'question'      => app(EvaluatorCSATController::class)->getCSATQuestionsAccordingToRating($this->rating),
            'reasons'       => EvaluatorCSATFormReasonMapingReasource::collection($this->evaluatorCSATFormReasonMaping),

        ];
    }
}
