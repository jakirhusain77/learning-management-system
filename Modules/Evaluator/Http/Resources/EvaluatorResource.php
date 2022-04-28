<?php

namespace Modules\Evaluator\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class EvaluatorResource extends JsonResource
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
                    'full_name'
                ])
            ),
            // 'course'            => $this->evaluator_list->student_assignment->enrollment->course->only('course_name'),
            'total_assignments' => count($this->evaluator_listing),
            'pending_assignments' => count($this->evaluator_listing->where('is_email_sent', '=', 0)->whereBetween(
                'submitted_date', [
                    date(
                        'Y-m-d',
                        strtotime('-' . 7 . ' day')
                    ),
                    date('Y-m-d')." 23:59:59"
                ]
            )),
            'backlog_assignments' => count($this->evaluator_listing->where(
                'submitted_date',
                '<=',
                date(
                    'Y-m-d',
                    strtotime(
                        '-' . 7 . ' day'
                    )
                ) . ' 23:59:59'
            )->where('is_email_sent', '=', 0)),
            // 'backlog_assignments_percentage' => number_format((count($this->evaluator_listing->where(
            //     'submitted_date',
            //     '<=',
            //     date(
            //         'Y-m-d',
            //         strtotime(
            //             '-' . 7 . ' day'
            //         )
            //     ) . ' 23:59:59'
            // )->where('is_email_sent', '=', 0)) / count($this->evaluator_listing)) * 100, 2) . "%"
        ];
    }
}
