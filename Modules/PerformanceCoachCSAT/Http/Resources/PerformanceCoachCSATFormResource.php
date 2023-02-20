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
                    'rating',
                    'other_option',
                    'comment',
                    'status'
                ])
            ),
            'student' => $this->student?->only('full_name', 'email'),
            'allocatedPc' => $this->performanceCoach?->only('id', 'full_name'),
            'question' => app(
                PerformanceCoachCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating),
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
