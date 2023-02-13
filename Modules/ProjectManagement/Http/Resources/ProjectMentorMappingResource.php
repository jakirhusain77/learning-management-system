<?php

namespace Modules\ProjectManagement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ProjectMentorMappingResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'mentor_id',
                    'project_id',
                    'user'
                ])
            ),
            'mentor' => $this->user?->only('id', 'first_name', 'last_name')
        ];
    }
}
