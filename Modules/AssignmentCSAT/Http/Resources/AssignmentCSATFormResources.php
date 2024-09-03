<?php

namespace Modules\AssignmentCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentCSAT\Http\Controllers\AssignmentCSATController;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\Enrollment\Entities\Enrollment;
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
                Arr::only(parent::toArray($request), [
                    'rating',
                    'other',
                    'comment'
                ])
            ),
            'student'=> [
                'full_name' => $this->student->full_name,
                'country_code' => $this->student?->countryRelation?->phone_code,
                'phone' => $this->student->phone,
                'email' => $this->student->email
            ],
            // 'student'       => $this->student?->only('full_name'),
            // 'enrollment'    => $this->enrollment ? $this->enrollment->only('id', 'enrollment_code') : null,
            'course'        => $this->course->only('course_name'),
            'batch'         => $this->batch?->only('batch_date'),
            'package'       => $this->package ? $this->package->only('name') : null,
            'question'      => app(AssignmentCSATController::class)->getCSATQuestionsAccordingToRating($this->rating),
            // 'reasons'       => AssignmentCSATFormReasonsMappingResources::collection($this->assignmentCSATFormReasonsMapping),
            'reasons' => $this->getReason($this->assignmentCSATFormReasonsMapping),
            'submitted_date' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            // 'submitted_date' => $this->getDate($this->student_assignment),
            'assignment_topic' => $this->getAssignment($this->student_assignment),
            'bootcamp' => $this->getBootcamp($this->enrollment),
            'edmingle_batch_name' => $this->enrollment?->edmingleBatch?->edmingle_batch_name
        ];
    }

    private function getBootcamp($enrollment){
        $data = Enrollment::where('id', $enrollment->id)->select(['bootcamp_id', 'bootcamp_name'])->first();
        if($data->bootcamp_id != 0 || $data->bootcamp_id != null){
            return $data;
        } else{
            return null;
        }
    }

    private function getReason($assignmentCSATFormReasonsMapping){
        $final_result = [];
        foreach($assignmentCSATFormReasonsMapping as $value){
            $reasons = AssignmentCSATFormReasons::where('id', $value->reason_id)->first();
            array_push($final_result, [
                'id' => $reasons->id,
                'question' => $reasons->question
            ]);
        }
        return $final_result;
    }

    // get submitted date
    private function getDate($result){
        return $result->submitted_date;
    }

    // get assignment id
    private function getAssignment($student_assignment){
        $topic = $student_assignment->assignment?->topic?->only('title');
        return $topic;
        $assignmnet = Assignment::where('id', $result->assignment_id)->first();
        $topic = Topic::where('id', $assignmnet->topic_id)->first();
        return $topic->title;
    }
}

