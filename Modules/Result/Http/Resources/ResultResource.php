<?php

namespace Modules\Result\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Result\Entities\Result;
use Modules\Student\Http\Resources\StudentResource;
use Modules\StudentAssignment\Entities\StudentAssignment;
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
                    'status',
                    'student_id'
                ])
            ),
            'status' => $this->checkTheStatus(
                $this->status,
                $this->evaluation_date
            ),
            'evaluator' => $this->evaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'course_evaluators' => $this->student_assignment->enrollment->course->evaluators->map(
                function ($evaluator) {
                    return [
                        'id' => $evaluator->user->id,
                        'first_name' => $evaluator->user->first_name,
                        'last_name' => $evaluator->user->last_name
                    ];
                }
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

    private function checkTheStatus(mixed $status, $evaluation_date)
    {
        if (
            $status === Result::ACTIVE &&
            now()->gt(Carbon::make($evaluation_date))
        ) {
            return 'Backlog';
        }
        if ($status === Result::EVALUATED) {
            return 'Evaluated';
        }

        return 'Submitted';
    }
}
