<?php

namespace Modules\PerformanceCoachCSAT\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\PerformanceCoachCSAT\Http\Controllers\PerformanceCoachCSATController;

class PerformanceCoachCSATFormResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'rating',
                    'other_option',
                    // 'comment',
                    // 'status'
                ])
            ),
            'name' => $this->student?->full_name,
            'email' => $this->student?->email,
            'stuReg' => $this->student?->reg_code,
            'student' => $this->student?->full_name,
            'allocatedPc' => $this->performanceCoach?->full_name,
            'submitted_date' => $this->created_at,
            'question' => app(
                PerformanceCoachCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating)?->question,
            'reasons' => $this->performanceCoachCSATFormReasonMapping->map(
                function ($item) {
                    return [
                        'id' => $item['performanceCoachCSATFormReason']['id'],
                        'question' =>
                            $item['performanceCoachCSATFormReason']['question']
                    ];
                }
            ),
            'submitted_date' => date(
                'Y-m-d H:i:s',
                strtotime($this->created_at)
            )
        ];
    }
}
