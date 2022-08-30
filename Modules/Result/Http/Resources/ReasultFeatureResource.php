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

class ReasultFeatureResource extends JsonResource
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
                    'status',
                    'plagiarism_result',
                    'plagiarism_result_file',
                    'submitted_date',
                    'submitted_file',
                    'feedback_file',
                    'feedback_file_original_name',
                    'feedback_link',
                    'evaluation_date',
                    'evaluation_due_date',
                    'is_email_sent',
                    'feedback_to_student',
                    'is_review_done',
                    'waive_marks',
                    'feature_assignment',
                    'bootcamp_id',
                    'status',
                    'status',
                    'status',
                    'student_id'
                ])
            ),
            'course' => $this->student_assignment->enrollment->course->only(
                'id',
                'course_name'
            ),
            'topic' => $this->student_assignment->assignment->topic->only(
                'id',
                'title'
            )
        ];
    }
}
