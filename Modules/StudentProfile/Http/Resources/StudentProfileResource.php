<?php

namespace Modules\StudentProfile\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\StudentProfile\Http\Controllers\StudentProfileController;

class StudentProfileResource extends JsonResource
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
                    'email',
                    'phone',
                    'address',
                    'pin_code',
                    'city',
                    'state',
                    'country',
                    'gender',
                    'reg_code',
                ])
            ),
            // 'enrollment' => $this->enrollmentQuestionAnswers,
            'enrollment'            => app(StudentProfileController::class)->getQuestionAnswer($this->enrollmentQuestionAnswers),
        ];
    }
}
