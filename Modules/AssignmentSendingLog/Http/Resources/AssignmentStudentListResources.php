<?php

namespace Modules\AssignmentSendingLog\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class AssignmentStudentListResources extends JsonResource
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
                    'process_id',
                    'assignment_type',
                    'server_request',
                    'csv_file_location',
                    'created_by',
                    'created_at',
                    'updated_by',
                    'updated_at',
                ])
            ),
            'details' => AssignmentLogMappingListResources::collection($this->assignmentLogMapping),

        ];
    }
}
