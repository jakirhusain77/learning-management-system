<?php

namespace Modules\Assignment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\Topic\Http\Resources\TopicResource;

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
                    'topic_id',
                    'plagiarism',
                    'assignment_type'
                ])
            ),
            'created_at' => date(
                'Y-m-d h:i:s a', 
                strtotime($this->created_at)
            ),
            'plagiarism' =>
                $this->plagiarism === Assignment::PLAGIARISM_YES ? 'Yes' : 'No',
            'assignment_type' =>
                $this->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'course' => $this->course->only('id', 'course_name'),
            'topic' => TopicResource::make($this->topic),
            'tags' => TagResource::collection($this->tags),
            'package' => $this->package?->only('id', 'name'),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}
