<?php

namespace Modules\AssignmentSendingLog\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class AssignmentLogMappingResources extends JsonResource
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
                    'id',
                    'assignment_log_id',
                    'assignment_id',
                    'enrollment_id',
                    'student_name',
                    'student_email',
                    'student_id',
                    'assignment_code',
                    'assignment_type',
                    'sent_status',
                    'created_at',
                    'updated_by',
                    'updated_at',
                ])
            ),
            'course' => $this->enrollment->course->only('course_name'),
            'batch' => $this->enrollment->batch?->only('batch_date'),
            $this->enrollment->edmingleBatch?->only('edmingle_batch_name')

        ];
    }
}
