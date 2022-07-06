<?php

namespace Modules\Result\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Result\Entities\Result;
use Modules\Result\Http\Controllers\ResultController;
use Modules\Student\Http\Resources\StudentResource;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
use Modules\User\Http\Resources\UserResource;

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
                    'is_email_sent',
                    'student_id',
                    'submitted_date'
                ])
            ),
            'submitted_date' => date(
                'Y-m-d h:i:s a',
                strtotime($this->submitted_date)
            ),
            'evaluation_due_date' => date(
                'Y-m-d',
                strtotime($this->submitted_date . '+7 days')
            ),
            'evaluation_due_date_backlog' => $this->getIfDuedateBackLog(
                $this->mail_notification_sent_date,
                $this->submitted_date
            ),
            'evaluation_date_delayed' => $this->getIfEvaluatedDateDelay(
                $this->mail_notification_sent_date,
                $this->submitted_date
            ),
            'is_email_sent' =>
                $this->is_email_sent === Result::EMAIL_SENT ? 'Yes' : 'No',
            'status' => $this->checkTheStatus(
                $this->status,
                $this->evaluation_date
            ),
            'marks_deduction' => $this->calculateMarksDeduction(
                $this->student_assignment->submission_last_date,
                $this->submitted_date
            ),
            'evaluator' => $this->evaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'defult_evaluator' => app(
                ResultController::class
            )->getDefaultEvaluatorDetails(
                $this->student_assignment->enrollment->course
                    ->default_evaluator_id
            ),
            'default_written_evaluator' => app(
                ResultController::class
            )->getDefaultEvaluatorDetails(
                $this->student_assignment->enrollment->course
                    ->default_written_evaluator_id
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
            'enrollment' => EnrollmentResource::make(
                $this->student_assignment->enrollment
            ),
            'assignment' => AssignmentResource::make(
                $this->student_assignment->assignment
            ),
            'student' => StudentResource::make($this->student),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            )
        ];
    }

    private function getIfDuedateBackLog(
        $mail_notification_sent_date = null,
        $submitted_date
    ) {
        if ($mail_notification_sent_date === null) {
            $dueDate = strtotime(
                date(
                    'Y-m-d',
                    strtotime($submitted_date . '+7 days')
                )
            );
            if (date('Y-m-d') > $submitted_date) {
                $diff =
                    (strtotime(date('Y-m-d')) -$dueDate) /
                    86400;
                return $diff;
            }
        }
        
        return null;        
    }

    private function getIfEvaluatedDateDelay(
        $mail_notification_sent_date = null,
        $submitted_date
    ) {
        if ($mail_notification_sent_date !== null) {
            $dueDate = strtotime(
                    date(
                        'Y-m-d',
                        strtotime($submitted_date . '+7 days')
                    )
                );
            if(date('Y-m-d',strtotime($submitted_date . '+7 days')) == date('Y-m-d',strtotime($mail_notification_sent_date))){
                return null;
            }

            if($dueDate < $mail_notification_sent_date){
                $diff =
                    (strtotime($mail_notification_sent_date) - $dueDate) /
                    86400;
                return $diff;
            }
        }        

        return null;        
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

    /**
     * @param $lastSubmissionDate
     * @param $submittedDate
     * @return float|int
     */
    private function calculateMarksDeduction(
        $lastSubmissionDate,
        $submittedDate
    ): float|int {
        $lastSubmissionDate = Carbon::make($lastSubmissionDate);
        $submittedDate = Carbon::make($submittedDate);
        if(!is_null($lastSubmissionDate) && !is_null($submittedDate)){
            if ($submittedDate->gt($lastSubmissionDate)) {
                if ($submittedDate->diffInDays($lastSubmissionDate) === 1) {
                    return 0.5;
                }
                if ($submittedDate->diffInDays($lastSubmissionDate) === 2) {
                    return 1;
                }
                if ($submittedDate->diffInDays($lastSubmissionDate) === 3) {
                    return 1.5;
                }
                if ($submittedDate->diffInDays($lastSubmissionDate) === 4) {
                    return 2;
                }
                if ($submittedDate->diffInDays($lastSubmissionDate) === 5) {
                    return 2.5;
                }
                if ($submittedDate->diffInDays($lastSubmissionDate) > 5) {
                    return 3;
                }
            }
        }
        return 0;
    }
}
