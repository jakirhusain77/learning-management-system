<?php

namespace Modules\Enrollment\Http\Resources;

use App\Models\DeactivatingComment;
use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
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
                    'bootcamp_id',
                    'course_expiry_date',
                    'batch_assigning_eligibility',
                    'enrollment_expire_at',
                    'total_exercises',
                    'is_certified',
                    'enrollment_code_created_at',
                    'id'
                ])
            ),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'course' => $this->course?->only('course_name', 'id'),
            'batch_assigner' => $this->batchAssigner?->only([
                'id',
                'first_name',
                'last_name'
            ]),
            'creator' => $this->creator?->only([
                'id',
                'first_name',
                'last_name'
            ]),
            'is_written' => $this->course->category?->id == 8 ? 'Y' : 'N', // CHECK IF ENROLLMENT COURSE CATEGORY IS WRITTEN, WRITTEN CATEGORY ID WILL ALWAYS BE 8
            'package' => $this->package?->only('name'),
            'enrollment_at' => $this->enrollment_code_created_at,
            'type' => $this->checkType(
                $this->type,
                $this->package,
                $this->bootcamp_id
            ),
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('batch_date', 'id'),
            'student' => $this->student->only(
                'full_name',
                'email',
                'phone',
                'id'
            ),

            'witten_exercises' => $this->studentAssignments
                ->where('assignment.assignment_type', Assignment::TYPE_WRITTEN)
                ->sum('number_of_exercises'),

            'subjective_exercises' => $this->studentAssignments
                ->where('assignment.assignment_type', Assignment::TYPE_SUBJECTIVE)
                ->sum('number_of_exercises'),

            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
                $this->student_id,
                $this->id,
                $this->bootcamp_id
            ),

            'subjective_exercises_completed' => app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent($this->student->id, $this->id),

            'comments' => $this->getComments(
                $this->comments()
                    ->latest('id')
                    ->get()
            ),

            'tags' => $this->tags->pluck('name')
        ];
    }

    private function getComments($comments)
    {
        if ($comments->count() > 0) {
            $final_array = [];
            foreach ($comments as $value) {
                $user = User::find($value->created_by);
                $final_array[] = [
                    'id' => $value->id,
                    'comment_by' => $user?->full_name,
                    'comment' => $value?->comment,
                    'comment_type' =>
                        $value->status == DeactivatingComment::ACTIVE
                            ? 'Active'
                            : 'Deactive',
                    'created_at' => $value->created_at->format('Y-m-d H:i:s')
                ];
            }
            return $final_array;
        }
    }

    private function checkType($type, $package, $bootcampId)
    {
        if ($type == Enrollment::PACKAGE_BATCH_ENROLLMENT) {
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
