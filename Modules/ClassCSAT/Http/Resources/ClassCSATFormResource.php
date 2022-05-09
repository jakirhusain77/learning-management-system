<?php

namespace Modules\ClassCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;

class ClassCSATFormResource extends JsonResource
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
                    'updated_at'
                ])
            ),
            'course'        => 1,
            'batch'         => 1,
            'package'       => 1,
            'class'         => $this->class_occurance_date->classes->only('id', 'class_name'),
            'student'       => $this->student->only('id', 'full_name'),
            'question'      => app(ClassCSATController::class)->getCSATQuestionsAccordingToRating($this->rating),
            'reasons'       => ClassCSATFormReasonMapingReasource::collection($this->classCSATFormReasonMaping)
        ];
    }
}
