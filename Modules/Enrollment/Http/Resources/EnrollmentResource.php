<?php

namespace Modules\Enrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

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
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'updated_by',
                    'student_id',
                    'course_id',
                    'batch_id',
                    'package_id',
                    'created_by',
                    'reference_package',
                    'course_expiry_date'
                ])
            ),
            'created_at' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            'course_expiry_date' => date(
                'Y-m-d H:i:s',
                strtotime($this->course_expiry_date)
            ),
            'course' => $this->course->only('id', 'course_name'),
            'package' => $this->package?->only('id', 'name'),
            'type' => $this->checkType($this->package, $this->bootcamp_id),
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('id', 'batch_date'),
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone'
            ),
            // // 'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            // // 'total_exercises' => $this->course->assignments->count(),

            /** static data */
            'total_exercises' => 20,
            'witten_exercises' =>10,
            'subjective_exercises' =>10,
            'witten_exercises_completed' =>5,
            'subjective_exercises_completed' =>5,
            /** static data */

            // 'total_exercises' => $this->totalExcercise(
            //     $this->studentAssignments
            // ),

            // 'witten_exercises' => $this->writtenExcercise(
            //     $this->studentAssignments
            // ),
            // 'subjective_exercises' => $this->subjectiveExcercise(
            //     $this->studentAssignments
            // ),

            // // 'subjective_exercises' => $this->studentAssignments->assignments
            // //     ->where('assignment_type', '=', Assignment::TYPE_SUBJECTIVE)
            // //     ->count(),
            // // 'witten_exercises_completed' => 0,
            // // 'subjective_exercises_completed' => 0,

            // 'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
            //     $this->student_id,
            //     $this->id,
            //     $this->bootcamp_id
            // ),

            // 'subjective_exercises_completed' => app(
            //     CourseCompletionMasterController::class
            // )->getSubjectiDoneByStudent($this->student->id, $this->id),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    private function checkType($package, $bootcampId)
    {
        if ($package) {
            return 'Package';
        }
        if ($bootcampId) {
            return 'Bootcamp';
        }
        return 'Standard';
    }

    private function totalExcercise($studentAssignments)
    {
        $data = 0;
        foreach ($studentAssignments as $val) {
            $data += $val['number_of_exercises'];
        }
        return $data;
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
