<?php

namespace Modules\ProjectManagement\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\User\Http\Resources\UserResource;

class ProjectResource extends JsonResource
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
                    'course_id',
                    'batch_id',
                    'created_by',
                    'updated_by',
                    'course',
                    'batch',
                    'mentors',
                    'creator',
                    'updater'
                ])
            ),
            'course' => $this->course->only('id', 'course_name'),
            'batch' => $this->batch->only('id', 'batch_date'),
            'mentor' => ProjectMentorMappingResource::collection(
                $this->mentors
            ),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}
