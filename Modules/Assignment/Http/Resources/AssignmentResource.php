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
                Arr::only(parent::toArray($request), [
                    'id',
                    'status',
                    'word_count',
                    'assignment_download_file',
                    'number_of_exercises',
                    'assignment_code'
                ])
            ),
            'created_at' => date(
                'Y-m-d G:i:s a', 
                strtotime($this->created_at)
            ),
            'plagiarism' =>
                $this->plagiarism === Assignment::PLAGIARISM_YES ? 'Yes' : 'No',
            'assignment_type' =>
                $this->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'topic' => TopicResource::make($this->topic),
            'tags' => TagResource::collection($this->tags),
        ];
    }
}
