<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Enrollment\Entities\Enrollment;

class NPSFormResource1 extends JsonResource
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
                    'experience',
                    'rating',
                    'created_at'
                ])
            ),
            'survey_type'   => $this->survey_type == 'one_month' ? 'one month' : $this->survey_type,
            // 'student'       => $this->student->only('id', 'full_name', 'email', 'phone'),
            'student' => [
                'id' => $this->student->id,
                'full_name' => $this->student->full_name,
                'email' => $this->student->email,
                'country_code' => $this->student?->countryRelation?->phone_code,
                'phone' => $this->student->phone,
            ],
            'enrollment'    => $this->enrollment->only('id', 'enrollment_code'),
            'course'        => $this->course->only('id', 'course_name'),
            'batch'         => $this->batch->only('id', 'batch_date'),
            'reasons'       => NPSFormReasonMapingResource::collection($this->NPSFormReasonsMapping),
            'submitted_date' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            'bootcamp'      => $this->getBootcamp($this->enrollment),
            // 'submitted_date' => $this->getDate($this->enrollment)
        ];
    }

    private function getDate($enrollment){
        return $this->studentAssignments?->only('id');
    }

    private function getBootcamp($enrollment){
        $data = Enrollment::where('id', $enrollment->id)->select(['bootcamp_id', 'bootcamp_name'])->first();
        if($data->bootcamp_id != 0 || $data->bootcamp_id != null){
            return $data;
        } else{
            return null;
        }
    }
}
