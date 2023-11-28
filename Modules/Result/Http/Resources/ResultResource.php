<?php

namespace Modules\Result\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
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
use Tests\Feature\students;

class ResultResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge([
                'id' => $this->id,
                'waive_marks' => $this->waive_marks,
                'feedback_file' => $this->feedback_file,
                'feedback_link' => $this->feedback_link,
                'feedback_file_name' => $this->feedback_file_original_name,
                'submitted_file' => $this->submitted_file,
                'feature_assignment' => $this->feature_assignment,
                'plagiarism_result' => $this->plagiarism_result,
                'plagiarism_result_file' => $this->plagiarism_result_file,
            ]),
            'submitted_date' => Carbon::make($this->submitted_date)?->format(
                'Y-m-d G:i:s'
            ),
            'evaluation_due_date' => Carbon::make(
                $this->evaluation_due_date
            )?->format('Y-m-d G:i:s'),
            'evaluation_date' => Carbon::make($this->evaluation_date)?->format(
                'Y-m-d G:i:s'
            ),
            'evaluation_due_date_backlog' => $this->getIfDueDateBackLog(
                $this->evaluation_due_date,
                $this->evaluation_date
            ),
            'evaluation_date_delayed' => $this->getIfEvaluatedDateDelay(
                $this->evaluation_due_date,
                $this->evaluation_date
            ),
            'is_email_sent' =>
                $this->is_email_sent === Result::EMAIL_SENT ? 'Yes' : 'No',
            'status' => $this->checkTheStatus(
                $this->status,
                $this->submitted_date,
                $this->evaluation_due_date
            ),
            'marks_deduction' => $this->calculateMarksDeduction(
                $this->student_assignment->submission_last_date,
                $this->submitted_date
            ),
            'evaluator' => $this->getEvaluator($this->evaluator),
            'defult_evaluator' => $this->student_assignment?->enrollment?->course?->defaultEvaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'default_written_evaluator' => $this->student_assignment?->enrollment?->course?->defaultWritingEvaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'student_assignment' => [
                'id' => $this->student_assignment->id,
                'submission_last_date' => $this->student_assignment->submission_last_date ? $this->student_assignment->submission_last_date . ' 23:59:59' : null,
            ],
            'enrollment_type' => $this->get_enrollment_type(
                $this->student_assignment->enrollment
            ),
            'enrollment' => $this->getEnrollmentInfo(
                $this->student_assignment->enrollment
            ),
            'assignment' => $this->getAssignmentInfo(
                $this->student_assignment->assignment
            ),
            'student' => $this->getStudentData($this->student),
            'result_scores' => ResultExerciseScoresResource::collection(
                $this->resultExerciseScores
            ),
            'edmingle_batch_name' => $this->student_assignment?->enrollment?->edmingleBatch?->edmingle_batch_name
        ];
    }

    /**
     * @param $evaluator
     * @return array|null
     */
    private function getEvaluator($evaluator): ?array
    {
        if (!is_null($evaluator)) {
            // assignment those are not evaluated for this evaluator
            return [
                'first_name' => $evaluator->first_name,
                'last_name' => $evaluator->last_name,
                'pending_count' =>
                    $evaluator->pending_assignments +
                    $evaluator->backlog_assignments
            ];
        }

        return null;
    }

    /**
     * @param $enrollment
     * @return string
     */
    private function get_enrollment_type($enrollment): string
    {
        if ($enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT) {
            return 'Package With Batch';
        }
        if (
            $enrollment->bootcamp_id == null &&
            $enrollment->bootcamp_name == null &&
            $enrollment->package_id == null
        ) {
            return 'Standard';
        }
        if (
            $enrollment->bootcamp_id == null &&
            $enrollment->bootcamp_name == null
        ) {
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
            $batch_date = ['batch_date' => $enrollment->batch->batch_date];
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
            )->getSubjectiDoneByStudent(
                $enrollment->student->id,
                $enrollment->id
            ),
            'subjective_exercises' =>
                $enrollment->subjective_assignments_exercise_count,
            'course' => $enrollment->course->only('id', 'course_name'),
            'batch' => $batch_date
        ];
    }

    private function getIfDueDateBackLog(
        $evaluation_due_date,
        $evaluation_date
    ): ?float {
        if (is_null($evaluation_date) && !is_null($evaluation_due_date)) {
            if ($evaluation_due_date->lt(now())) {
                $startEvaluationDueDate = $evaluation_due_date->startOfDay();
                $now = Carbon::now()->startOfDay();
                return floor($now->diffInDays($startEvaluationDueDate));
            }
        }

        return null;
    }

    private function getIfEvaluatedDateDelay(
        $evaluation_due_date,
        $evaluation_date
    ): ?float {
        if (!is_null($evaluation_date) && !is_null($evaluation_due_date)) {
            if ($evaluation_due_date->lt($evaluation_date)) {
                $startEvaluatationDay = $evaluation_date->startOfDay();
                $startEvaluationDueDate = $evaluation_due_date->startOfDay();
                return floor(
                    $startEvaluatationDay->diffInDays($startEvaluationDueDate)
                );
            }
        }

        return null;
    }

    private function checkTheStatus(
        mixed $status,
        $submitted_date,
        $evaluation_due_date
    ) {
        if (
            ($status === Result::ACTIVE || $status === Result::RESUBMIT) &&
            // now()->gt(Carbon::make($submitted_date)?->addDays(7))
            now() > $evaluation_due_date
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
    public function getStudentData($student){
        return [
            'full_name'=> $student->full_name,
            'email'=>$student->email,
            'phone'=>$student->phone,
            'country_code'=>$student->countryRelation?->phone_code
        ];

    }
}
