<?php

namespace Modules\Enrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;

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
                    'reference_package'
                ])
            ),
            'course' => $this->course->only('id', 'course_name'),
            'package' => $this->package?->only('id', 'name'),
            'type' => $this->package ? 'Package' : 'Standard',
            'reference_package' => $this->referencePackage?->only('name'),
            'batch' => $this->batch?->only('id', 'batch_date'),
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone'
            ),
            // 'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'total_exercises' => $this->course->assignments->count(),
            'witten_exercises' => $this->course->assignments
                ->where('assignment_type', '=', Assignment::TYPE_WRITTEN)
                ->count(),
            'subjective_exercises' => $this->course->assignments
                ->where('assignment_type', '=', Assignment::TYPE_SUBJECTIVE)
                ->count(),
            'witten_exercises_completed' => 0,
            'subjective_exercises_completed' => 0,
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}
