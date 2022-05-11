<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\StudentDashboard\Http\Controllers\StudentDashboardController;
use Modules\StudentProfile\Http\Controllers\StudentProfileController;

class TopperListResource extends JsonResource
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
                    'course_id',
                    'batch_id'
                ])
            ),
            'data' => app(StudentDashboardController::class)->getEnollmentment($this->course_id, $this->batch_id),
            // 'enrollment' => $this->enrollmentQuestionAnswers,
            // 'enrollment'            => app(StudentProfileController::class)->getQuestionAnswer($this->enrollmentQuestionAnswers),
        ];
    }
}
