<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class ResultResource extends JsonResource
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
                    'id',
                    'assignment_id',
                    'submitted_date',
                    'waive_marks'
                ])
            ),
            'submission_last_date' => $this->student_assignment->only('submission_last_date'),
            'scores' => $this->resultExerciseScores->map(function($score){
                return $score->obtain_marks;
            }),
            'evaluator' => $this->evaluator->only('full_name', 'email', 'phone'),
            'question' => $this->student_assignment->assignment->only('assignment_download_file')
        ];
    }
}
