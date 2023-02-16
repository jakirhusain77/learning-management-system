<?php

namespace Modules\Course\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CourseMentorsMappingResource extends JsonResource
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
                    'mentor_id',
                    'course_id',
                    'user'
                ])
            ),
            'mentor' => $this->user?->only('id', 'first_name', 'last_name')
        ];
    }
}
