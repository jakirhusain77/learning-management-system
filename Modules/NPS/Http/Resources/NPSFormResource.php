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
                Arr::except(parent::toArray($request), [
                    // 'created_at',
                    'updated_at'
                ])
            ),

            //Need to talk to Umair
            // 'course' => $this->course->only('id', 'course_name'),
            // 'batch' => $this->batch?->only('id', 'batch_date'),
            // 'student' => $this->student->only(
            //     'id',
            //     'full_name',
            //     'email',
            //     'phone'
            // ),
            // 'enrollment' => $this->enrollmentId->only('id','enrollment_code')

        ];
    }
}
