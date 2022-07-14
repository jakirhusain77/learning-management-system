<?php

namespace Modules\StudentAssignment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\Topic\Http\Resources\TopicResource;

class StudentAssignmentAssignmentResource extends JsonResource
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
                    'word_count',
                    'assignment_code',
                    'number_of_exercises',
                    'assignment_download_file'
                ])
            ),
            'plagiarism' =>
                $this->plagiarism === Assignment::PLAGIARISM_YES ? 'Yes' : 'No',
            'assignment_type' =>
                $this->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'topic' => StudentAssignmentTopicResource::make($this->topic),
            'tags' => TagResource::collection($this->tags),
        ];
    }
}
