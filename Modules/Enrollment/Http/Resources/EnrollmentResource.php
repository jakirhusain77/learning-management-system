<?php

namespace Modules\Enrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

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
                    'created_by'
                ])
            ),
            'course' => $this->course->only('id', 'course_name'),
            'package' => $this->package->only('id', 'name'),
            'batch' => $this->batch->only('id', 'batch_date'),
            'student' => $this->student->only('id', 'full_name'),
            'created_by' => $this->creator?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'updated_by' => $this->updater?->only(
                'id',
                'first_name',
                'last_name'
            )
        ];
    }
}
