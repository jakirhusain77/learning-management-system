<?php

namespace Modules\Result\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;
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
                Arr::only(parent::toArray($request), [
                    'id',
                    'waive_marks',
                    'mail_notification_sent_date',
                    'feedback_file',
                    'submitted_file',
                    'feature_assignment',
                    'plagiarism_result',
                    'plagiarism_result_file',
                    'evaluation_date'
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
            'evaluator' => $this->getEvaluator($this->evaluator),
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
            // 'course_evaluators' => $this->student_assignment->enrollment->course->evaluators->map(
            //     function ($evaluator) {
            //         return [
            //             'id' => $evaluator->user->id,
            //             'first_name' => $evaluator->user->first_name,
            //             'last_name' => $evaluator->user->last_name
            //         ];
            //     }
            // ),
            'student_assignment' => $this->student_assignment->only(
                'submission_last_date',
                'id'
            ),
            'enrollment_type' => $this->get_enrollment_type($this->student_assignment->enrollment),
            'enrollment' => $this->getEnrollmentInfo(
                $this->student_assignment->enrollment
            ),
            'assignment' => $this->getAssignmentInfo(
                $this->student_assignment->assignment
            ),
            'student' => $this->student->only('full_name', 'email', 'phone'),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            )
        ];
    }

    private function getEvaluator($evaluator){
        if(!is_null($evaluator)){
            $data = app(ResultController::class)->getEvaluatorPendingDetails($this->evaluator->id);
            $pending = $data['pending_assignment'] ?? 0;
            $backlog = $data['backlog_assignment'] ?? 0;
            $total_pending = $pending + $backlog; // assignment those are not evaluated for this evaluator
            return [
                'first_name' => $evaluator->first_name,
                'last_name' => $evaluator->last_name,
                'pending_count' => $total_pending
            ];
        } else{
            return null;
        }
    }

    private function get_enrollment_type($enrollment){
        if($enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT){
            return 'Package With Batch';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null && $enrollment->package_id == null){
            return 'Standard';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null){
            return 'Package';
        }
        return 'Bootcamp';
    }

    private function getAssignmentInfo($assignment)
    {
        return [
            'topic' => $assignment->topic->only('title'),
            'assignment_code' => $assignment->assignment_code,
            'assignment_type' =>
                $assignment->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'number_of_exercises' => $assignment->number_of_exercises
        ];
    }

    private function getEnrollmentInfo($enrollment)
    {
        if ($enrollment->batch) {
            $batch_date = [
                'batch_date' => $enrollment->batch->batch_date
            ];
        } else {
            $batch_date = null;
        }
        return [
            'enrollment_code' => $enrollment->enrollment_code,
            'total_exercises' => $enrollment->total_exercises,
            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
                $enrollment->student_id,
                $enrollment->id,
                $enrollment->bootcamp_id
            ),
            'witten_exercises' =>
                $enrollment->written_assignments_exercise_count,
            'subjective_exercises_completed' => app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent($enrollment->student->id, $enrollment->id),
            'subjective_exercises' =>
                $enrollment->subjective_assignments_exercise_count,
            'course' => $enrollment->course->only('id', 'course_name'),
            'batch' => $batch_date
        ];
    }

    private function getIfDuedateBackLog(
        $mail_notification_sent_date = null,
        $submitted_date
    ) {
        if ($mail_notification_sent_date === null) {
            $dueDate = strtotime(
                date('Y-m-d', strtotime($submitted_date . '+7 days'))
            );
            if ($dueDate > date('Y-m-d')) {
                $diff = ($dueDate - strtotime(date('Y-m-d'))) / 86400;
                return floor($diff);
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
                date('Y-m-d', strtotime($submitted_date . '+7 days'))
            );

            if (strtotime($mail_notification_sent_date) > $dueDate) {
                $diff =
                    (strtotime($mail_notification_sent_date) - $dueDate) /
                    86400;
                return floor($diff);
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

    private function totalWittenExercisesCompleted(
        $student_id,
        $enrollment_id,
        $bootcamp_id
    ) {
        $data = 0;
        if ($bootcamp_id !== null) {
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent(
                $student_id,
                $enrollment_id,
                $bootcamp_id
            );

            return $data;
        }

        $data = app(
            CourseCompletionMasterController::class
        )->getWrittenDoneByStudent($student_id, $enrollment_id);

        return $data;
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
        if (!is_null($lastSubmissionDate) && !is_null($submittedDate)) {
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
