<?php

namespace Modules\StudentAssignment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class StudentAssignmentResubmissionResource extends JsonResource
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
                    'student_id',
                    'plagiarism_result',
                    'plagiarism_result_file',
                    'submitted_date',
                    'submitted_file',
                    'feedback_file  ',
                    'feedback_file_original_name',
                    'feedback_link',
                    'mail_notification_sent_date',
                    'evaluation_date',
                    'feedback_to_student',
                    'is_review_done',
                    'waive_marks',
                    'feature_assignment',
                    'bootcamp_id'
                ])
            ),
                'student_assignment' => $this->student_assignment->only(
                'id',
                'submit_counter',
            )
        ];
    }

  

}
