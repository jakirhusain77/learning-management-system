<?php

namespace Modules\PerformanceCoachCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoachCSAT\Http\Controllers\PerformanceCoachCSATController;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;

class PerformanceCoachCSATFormResource extends JsonResource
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
                    'rating',
                    'other_option',
                    'comment',
                    'status'
                ])
            ),
            'batch' => $this->result->student_assignment->enrollment->batch?->only(
                'id',
                'batch_date'
            ),
            'course' => $this->result->student_assignment->enrollment->course?->only(
                'id',
                'course_name'
            ),
            'package' => $this->result->student_assignment->enrollment->package?->only(
                'id',
                'name'
            ),
            // 'assignment' => $this->result->student_assignment->assignment
            //     ?->only('id', 'assignment_code'),
            'student' => $this->student?->only('full_name', 'email'),
            'evaluator' => $this->evaluator?->only('id', 'full_name'),
            'question' => app(
                PerformanceCoachCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating),
            // 'reasons' => PerformanceCoachCSATFormReasonMapingReasource::collection(
            //     $this->evaluatorCSATFormReasonMaping
            // ),
            'reasons' => $this->getReason($this->evaluatorCSATFormReasonMaping),
            'assignment_id' => $this->getAssignment($this->result),
            'submitted_date' => date(
                'Y-m-d H:i:s',
                strtotime($this->created_at)
            ),
            'bootcamp' => $this->getBootcamp(
                $this->result->student_assignment->enrollment
            )
            // 'submitted_date' => $this->getDate($this->result),
        ];
    }

    private function getBootcamp($enrollment)
    {
        $data = Enrollment::where('id', $enrollment->id)
            ->select(['bootcamp_id', 'bootcamp_name'])
            ->first();
        if ($data->bootcamp_id != 0 || $data->bootcamp_id != null) {
            return $data;
        } else {
            return null;
        }
    }

    // get submitted date
    private function getDate($result)
    {
        return $result->submitted_date;
    }

    // get assignment id
    private function getAssignment($result)
    {
        return $result->assignment_id;
    }

    private function getReason($evaluatorCSATFormReasonMaping)
    {
        $final_result = [];
        foreach ($evaluatorCSATFormReasonMaping as $value) {
            $reasons = PerformanceCoachCSATFormReason::where(
                'id',
                $value->reason_id
            )->first();
            array_push($final_result, [
                'id' => $reasons->id,
                'question' => $reasons->question
            ]);
        }
        return $final_result;
    }
}
