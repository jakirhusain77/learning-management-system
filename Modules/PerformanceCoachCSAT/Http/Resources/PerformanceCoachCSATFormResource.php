<?php

namespace Modules\PerformanceCoachCSAT\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\PerformanceCoachCSAT\Database\factories\PerformanceCoachCSATFormReasonMappingFactory;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReasonMaping;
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
                    'comment',
                    // 'status'
                ])
            ),
            'name' => $this->student?->full_name,
            'email' => $this->student?->email,
            'stuReg' => $this->student?->reg_code,
            'student' => $this->student?->full_name,
            'phone' => $this->student?->phone,
            'country_code' => $this->student?->countryRelation?->phone_code,
            'allocatedPc' => $this->performanceCoach?->full_name,
            'submitted_date' => $this->created_at,
            'question' => app(
                PerformanceCoachCSATController::class
            )->getCSATQuestionsAccordingToRating($this->rating)?->question,
            'reasons' => $this->performanceCoachCSATFormReasonMapping->filter(function ($item) {
                return $item['performanceCoachCSATFormReason']['is_common'] != 'Y';
            })->map(
                function ($item) {
                    return [
                        'id' => $item['performanceCoachCSATFormReason']['id'],
                        'question' => $item['performanceCoachCSATFormReason']['question']
                    ];
                }
            ),
            'commonQuestion' => $this->commonQuestions($this->id),
            'commonReason' => $this->commonAnswers($this->id),
            'submitted_date' => date(
                'Y-m-d H:i:s',
                strtotime($this->created_at)
            )
        ];
    }

    public function commonQuestions($csat_id)
    {
        $reasons = PerformanceCoachCSATFormReasonMaping::where('csat_id', $csat_id)->get();
        if($reasons->count() > 0){
            $parent_question_id = 18;
            $common_question = false;
            foreach($reasons as $value){
                $checkCommon = PerformanceCoachCSATFormReason::where('id', $value->reason_id)->where('parent_id', $parent_question_id)->first();
                if($checkCommon){
                    $common_question = true;
                }
            }
            if($common_question){
                $checkCommon = PerformanceCoachCSATFormReason::where('id', $parent_question_id)->first();
                return $checkCommon->question;
            }
        }
    }

    public function commonAnswers($csat_id)
    {
        $result = [];
        $reasons = PerformanceCoachCSATFormReasonMaping::where('csat_id', $csat_id)->get();
        if($reasons->count() > 0){
            $parent_question_id = 18;
            $common_question = false;
            foreach($reasons as $value){
                $checkCommon = PerformanceCoachCSATFormReason::where('id', $value->reason_id)->where('parent_id', $parent_question_id)->first();
                if($checkCommon){
                    // $checkCommon = PerformanceCoachCSATFormReason::where('id', $value->reason_id)->where('parent_id', $parent_question_id)->first();
                    array_push($result, [
                        'id' => $checkCommon->id,
                        'question' => $checkCommon->question
                    ]);
                }
            }
        }
        return $result;
    }
}
