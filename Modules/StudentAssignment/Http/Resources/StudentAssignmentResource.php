<?php

namespace Modules\StudentAssignment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Enrollment\Http\Resources\EnrollmentResource;

class StudentAssignmentResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'updated_by',
                    'enrollment_id',
                    'assignment_id',
                    'package_id',
                    'created_by'
                ])
            ),
            'added_date' => $this->created_at,
            'updated_date' => $this->updated_at,
            'enrollment' => EnrollmentResource::make($this->enrollment),
            'assignment' => AssignmentResource::make($this->assignment),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}
