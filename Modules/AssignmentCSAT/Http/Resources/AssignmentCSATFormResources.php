<?php

namespace Modules\AssignmentCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController;

class AssignmentCSATFormResources extends JsonResource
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
                    'created_at',
                    'updated_at',
                ])
            ),
            'student'       => $this->student->only('id', 'full_name'),
            'enrollment'    => $this->enrollment ? $this->enrollment->only('id', 'enrollment_code') : null,
            'course'        => $this->course->only('id', 'course_name'),
            'batch'         => $this->batch?->only('id', 'batch_date'),
            'package'       => $this->package ? $this->package->only('id','name') : null,
            'question'      => app(AssignmentCSATController::class)->getCSATQuestionsAccordingToRating($this->rating),
            'reasons'       => AssignmentCSATFormReasonsMappingResources::collection($this->assignmentCSATFormReasonsMapping),
        ];
    }
}

