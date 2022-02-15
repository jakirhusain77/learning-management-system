<?php

namespace Modules\Assignment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AssignmentResource extends JsonResource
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
                    'created_by',
                    'updated_by',
                    'package_id',
                    'course_id',
                    'topic_id'
                ])
            ),
            'course' => $this->course->only('id', 'course_name'),
            'topic' => $this->topic->only('id', 'title'),
            'package' => $this->package?->only('id', 'name'),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}
