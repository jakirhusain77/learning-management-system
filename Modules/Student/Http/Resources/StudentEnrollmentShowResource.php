<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

class StudentEnrollmentShowResource extends JsonResource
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
                    'id',
                    'enrollment_code',
                    'created_at',
                    'bootcamp_name',
                    'current_percent',
                    'completed',
                    'certified_datetime',
                    'batch_assigning_eligibility',
                    'total_exercises'
                ])
            ),
            'status' => $this->status,
            'course' => [
                'id' => $this->course->id,
                'course_name' => $this->course->course_name,
                'image' => $this->course->image_path
                    ? $this->course->image_path
                    : 'https://images.unsplash.com/photo-1452421822248-d4c2b47f0c81?crop=entropy&cs=tinysrgb&fm=jpg&ixlib=rb-1.2.1&q=80&raw_url=true&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1374'
            ],
            'package' => $this->package?->only('id', 'name'),
            'batch' => $this->batch?->only('id', 'batch_date'),
            'student' => $this->student->only('full_name'),

            /** Static Data */
            'total_exercise' => $this->written_assignments_exercise_count + $this->subjective_assignments_exercise_count,
            'written_done_by_student' => $this->totalWittenExercisesCompleted(
                $this->student_id,
                $this->id,
                $this->bootcamp_id
            ),
            'subjective_done_by_student' => app(
                        CourseCompletionMasterController::class
                )->getSubjectiDoneByStudent($this->student->id, $this->id),
            'written_out_of' => $this->written_assignments_exercise_count,
            'subjective_out_of' => $this->subjective_assignments_exercise_count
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
