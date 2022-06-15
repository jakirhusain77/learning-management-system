<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class NPSFormResource extends JsonResource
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
                Arr::only(parent::toArray($request), [
                    'id',
                    'suggestions',
                    'survey_type',
                    'rating',
                    'reason',
                    'created_at'
                ])
            ),
            'student'       => $this->student->only('id', 'full_name', 'email', 'phone'),
            'enrollment'    => $this->enrollment->only('id', 'enrollment_code'),
            'course'        => $this->course->only('id', 'course_name'),
            'batch'         => $this->batch->only('id', 'batch_data'),
            'reasons'       => NPSFormReasonMapingResource::collection($this->NPSFormReasonsMapping),
            'submitted_date' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            // 'submitted_date' => $this->getDate($this->enrollment)
        ];
    }

    private function getDate($enrollment){
        return $this->studentAssignments?->only('id');
    }
}
