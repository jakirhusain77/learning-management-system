<?php

namespace Modules\StudentResults\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;

class StudentResultResource extends JsonResource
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
                    'submitted_file',
                    'feedback_file_original_name',
                    'mail_notification_sent_date',
                    'evaluation_date',
                    'is_email_sent',
                    'feedback_to_student',
                    'is_review_done',
                    'waive_marks',
                    'feature_assignment',
                    'bootcamp_id',
                    'status',
                    'student_id'
                ])
            ),
            'evaluator' => $this->evaluator?->only(
                'id',
                'first_name',
                'last_name',
                'email',
                'phone'
            ),
            'topic' => $this->student_assignment->assignment->topic->only('title'),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            )
        ];
    }
}
