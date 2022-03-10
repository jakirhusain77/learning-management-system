<?php

namespace Modules\Result\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Student\Http\Resources\StudentResource;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;

class ResultResource extends JsonResource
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
                    'evaluator_id',
                    'assignment_id',
                    'student_id'
                ])
            ),
            'evaluator' => $this->evaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'student_assignment' => $this->student_assignment->only(
                'id',
                'enrollment_id',
                'assignment_id',
                'submission_last_date',
                'submit_counter',
                'status',
                'number_of_exercises',
                'mandatory'
            ),
            'student' => StudentResource::make($this->student),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            )
        ];
    }
}
