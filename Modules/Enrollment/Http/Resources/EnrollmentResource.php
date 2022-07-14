<?php

namespace Modules\Enrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentResource extends JsonResource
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
                    'status',
                    'enrollment_code',
                    'bootcamp_name',
                    'course_expiry_date',
                    'batch_assigning_eligibility',
                    'total_exercises',
                    'is_certified',
                    'id'
                ])
            ),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'course_expiry_date' => $this->course_expiry_date
                ? $this->course_expiry_date->format('Y-m-d H:i:s')
                : null,
            'course' => $this->course?->only('course_name'),
            'package' => $this->package?->only('name'),
            'type' => $this->checkType($this->type, $this->package, $this->bootcamp_id),
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('batch_date'),
            'student' => $this->student->only('full_name', 'email', 'phone'),
            'witten_exercises' => $this->written_assignments_exercise_count,
            'subjective_exercises' =>
                $this->subjective_assignments_exercise_count,
            /** static data */
            'witten_exercises_completed' => 5,
            'subjective_exercises_completed' => 5
            /** static data */

            //            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
            //                $this->student_id,
            //                $this->id,
            //                $this->bootcamp_id
            //            ),
            //
            //            'subjective_exercises_completed' => app(
            //                CourseCompletionMasterController::class
            //            )->getSubjectiDoneByStudent($this->student->id, $this->id),
        ];
    }

    private function checkType($type, $package, $bootcampId)
    {
        if($type == Enrollment::PACKAGE_BATCH_ENROLLMENT){
            return 'Package With Batch';
        }
        if ($package) {
            return 'Package';
        }
        if ($bootcampId) {
            return 'Bootcamp';
        }
        return 'Standard';
    }

    private function writtenExcercise($studentAssignments)
    {
        $data = 0;
        foreach ($studentAssignments as $val) {
            $fetch = Assignment::query()
                ->where('id', $val['assignment_id'])
                ->where('assignment_type', Assignment::TYPE_WRITTEN)
                ->count();
            if ($fetch) {
                $data += $val['number_of_exercises'];
            }
        }

        return $data;
    }

    private function subjectiveExcercise($studentAssignments)
    {
        $data = 0;
        foreach ($studentAssignments as $val) {
            $fetch = Assignment::query()
                ->where('id', $val['assignment_id'])
                ->where('assignment_type', Assignment::TYPE_SUBJECTIVE)
                ->count();
            if ($fetch) {
                $data += $val['number_of_exercises'];
            }
        }
        return $data;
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
