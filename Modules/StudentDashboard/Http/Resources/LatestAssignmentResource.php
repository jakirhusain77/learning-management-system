<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\Enrollment\Http\Resources\EnrollmentResource;

class LatestAssignmentResource extends JsonResource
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
                    'created_by',
                    'updated_by'
                ])
            ),
            // 'enrollment' => EnrollmentResource::make($this->enrollment)->only('course'),
            // 'assignment' => AssignmentResource::make($this->assignment)->only('topic'),

            'assignment_downlod_file' => $this->assignment->assignment_download_file,
            'topic_name'  => $this->assignment->topic->title,
        
        ];
    }

}
