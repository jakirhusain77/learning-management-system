<?php

namespace Modules\StudentDashboardManagement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\AssignmentTag\Http\Resources\TagResource;

class StudentDashboardResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'full_name',
                    'status',
                    'phone',
                    'email',
                    'id',
                    'reg_code'
                ],)
            ),
            // 'country_code' => $this->countryRelation?->phone_code,
            // 'last_login' => $this->getLastLogin($this->last_login),
            // // 'enrollment_form_filled' => $this->enrollment_form_filled(
            // //     $this->enrollment_form_filled_at
            // // ),
            // 'enrollment_form_filled' => $this->enrollment_form_filled_at ? 'Y' : 'N',

            // 'courses' => $this->courses($this->enrollments),
            // 'bootcamp' => $this->bootcamp($this->enrollments),
            // 'packages' => $this->getPackages($this->enrollments),
            // 'batches' => $this->batch($this->enrollments),
            // 'tags' => TagResource::collection($this->tags),
            // 'country_id' => $this->countryRelation?->only('id', 'name', 'phone_code'),
            // 'father_name' => $this->father_name,
            // 'gender' => $this->gender,
            // 'lms_id' => $this->lms_id,
            // 'date_of_birth' => $this->date_of_birth,
            // 'linked_in_link' => $this->linked_in_link,

        ];
    }
}