<?php

namespace Modules\StudentAssignment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

class StudentAssignmentEnrollmentResource extends JsonResource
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
                    'enrollment_code',
                    'bootcamp_name',
                    'total_exercises'
                ])
            ),
            'course' => $this->course?->only('course_name'),
            'batch' => $this->batch?->only('batch_date'),
            'student' => $this->student->only('full_name', 'email', 'phone'),
            'witten_exercises' => $this->written_assignments_exercise_count,
            'subjective_exercises' =>
                $this->subjective_assignments_exercise_count,
            /** static data */
            // 'witten_exercises_completed' => 5,
            // 'subjective_exercises_completed' => 5
            /** static data */

            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
                $this->student_id,
                $this->id,
                $this->bootcamp_id
            ),

            'subjective_exercises_completed' => app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent($this->student->id, $this->id),
        ];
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

}
