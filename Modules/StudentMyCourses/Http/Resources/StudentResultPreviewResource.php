<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;

class StudentResultPreviewResource extends JsonResource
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
                    'is_email_sent',
                    'student_id'
                ])
            ),
            'assignment' => $this->student_assignment->assignment->topic->only('id','title'),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            )
        ];
    }
}