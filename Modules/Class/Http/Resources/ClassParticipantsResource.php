<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ClassParticipantsResource extends JsonResource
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
                    'join_time',
                    'is_attended',
                    'duration',
                    'filled_up_csat',
                    'classDate'
                ])
            ),
            'student' => $this->getStudentDetails($this->student),
            'class_status' =>
            $this->classes->status == 0 ? 'Cancelled' : (
                ($this->ClassOccurrenceDate?->class_end) < date('Y-m-d H:i:s') ? 'Completed' : 'Active'
            ),
        ];
    }
    public function getStudentDetails($student)
    {


        return [
            'name' => $student->full_name,
            'email' => $student->email,
            'phone' => $student->phone,
            'country_code' => $student->countryRelation?->phone_code
        ];
    }
}
