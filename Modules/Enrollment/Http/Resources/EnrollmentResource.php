<?php

namespace Modules\Enrollment\Http\Resources;

use App\Models\DeactivatingComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;

class EnrollmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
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
            // CHECK IF ENROLLMENT COURSE CATEGORY IS WRITTEN, WRITTEN CATEGORY ID WILL ALWAYS BE 8
            'is_written' => $this->course->category?->id == 8 ? 'Y' : 'N',
            'package' => $this->package?->only('name'),
            'enrollment_at' => $this->enrollment_code_created_at,
            'type' => $this->checkType(
                $this->type,
                $this->package,
                $this->bootcamp_id
            ),
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('batch_date', 'id'),
            // Now construct the 'student' array
            'student' => [
                'full_name' => $this->student->full_name,
                'email' => $this->student->email,
                'country_code' => $this->student?->countryRelation?->phone_code,
                'phone' => $this->student->phone,
                'id' => $this->student->id,
            ],
            'witten_exercises' => $this->studentAssignments
                ->where('assignment.assignment_type', Assignment::TYPE_WRITTEN)
                ->sum('number_of_exercises'),

            'subjective_exercises' => $this->studentAssignments
                ->where(
                    'assignment.assignment_type',
                    Assignment::TYPE_SUBJECTIVE
                )
                ->sum('number_of_exercises'),

            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(),

            'subjective_exercises_completed' => $this->completedSubjectiveExercisesCount(),
            'country_id' => optional($this->student->countryRelation)->only('id', 'name'),


            'comments' => $this->comments
                ->sortByDesc('id')
                ->map(function ($comment) {
                    return [
                        'id' => $comment->id,
                        'comment_by' => $comment?->creator?->full_name,
                        'comment' => $comment?->comment,
                        'comment_type' =>
                        $comment->status == DeactivatingComment::ACTIVE
                            ? 'Active'
                            : 'Deactive',
                        'created_at' => $comment->created_at->format(
                            'Y-m-d H:i:s'
                        )
                    ];
                }),

            'tags' => $this->whenLoaded('tags', function () {
                return $this->tags->pluck('name');
            }),
            'edmingle_batch_name' => $this->edmingleBatch?->edmingle_batch_name


        ];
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

    private function totalWittenExercisesCompleted(): int
    {
        if ($this->bootcamp_id !== null) {
            if ($this?->course?->course_type != Course::BOOTCAMP_COURSE) {
                return 0;
            }
            return $this->completedWrittenExercisesCount();
        }

        return $this->completedWrittenExercisesCount();
    }

    private function completedWrittenExercisesCount(): int
    {
        return $this->studentAssignments
            ->where('assignment.assignment_type', '=', Assignment::TYPE_WRITTEN)
            ->pluck('results')
            ->flatten()
            ->where('student_id', '=', $this->student_id)
            ->where('latest', '=', Result::ACTIVE)
            ->where('is_review_done', '=', Result::REVIEW_DONE)
            ->pluck('resultExerciseScores')
            ->flatten()
            ->count('id');
    }

    private function completedSubjectiveExercisesCount(): int
    {
        return $this->studentAssignments
            ->where(
                'assignment.assignment_type',
                '=',
                Assignment::TYPE_SUBJECTIVE
            )
            ->pluck('results')
            ->flatten()
            ->where('student_id', '=', $this->student_id)
            ->where('latest', '=', Result::ACTIVE)
            ->where('is_review_done', '=', Result::REVIEW_DONE)
            ->pluck('resultExerciseScores')
            ->flatten()
            ->whereNotNull('obtain_marks')
            ->count('id');
    }
}
