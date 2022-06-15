<?php

namespace Modules\AssignmentCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController;
use Modules\Assignment\Entities\Assignment;
use Modules\Topic\Entities\Topic;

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
            'student_email' => $this->getStudent($this->student),
            'submitted_date' => $this->getDate($this->student_assignment),
            'assignment_topic' => $this->getAssignment($this->student_assignment)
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
        $topic = $this->assignment?->topic?->only('title');
        return $topic;
        $assignmnet = Assignment::where('id', $result->assignment_id)->first();
        $topic = Topic::where('id', $assignmnet->topic_id)->first();
        return $topic->title;
    }
}

