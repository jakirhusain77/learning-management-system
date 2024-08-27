<?php

namespace Modules\ClassCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\ClassCSAT\Http\Resources\ClassCSATCourseResource;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;

class ClassCSATFormResource extends JsonResource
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
                    'other_opinion',
                    'comment',

                ])
            ),
            // 'course'            => ClassCSATCourseResource::collection($this->class_occurance_date->classes->classCourse),
            'course'            => app(ClassCSATController::class)->getCourseBatch($this->class_occurance_date->classes->classCourse),
            // 'course'        => $this->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->course->only('id', 'course_name');
            // }),
            // 'batch'         => $this->class_occurance_date->classes->classCourse->map(function($cc){
            //     return $cc->classCourseBatch->map(function($ccb){
            //         return $ccb->batch->only('id', 'batch_date');
            //     });
            // }),
            'package'       => $this->class_occurance_date->classes->classPackage->map(function($cp){
                return $cp->package->only('id', 'name');
            }),
            'class'         => $this->class_occurance_date->classes->only('class_name'),
            // 'student'       => $this->student->only('full_name'),
            'student' => [
                'full_name' => $this->student->full_name,
                'email' => $this->student->email,
                'country_code' => $this->student?->countryRelation?->phone_code,
                'phone' => $this->student->phone,
            ],
            'question'      => app(ClassCSATController::class)->getCSATQuestionsAccordingToRating($this->rating),
            // 'reasons'       => ClassCSATFormReasonMapingReasource::collection($this->classCSATFormReasonMaping),
            'reasons'       => $this->getReason($this->classCSATFormReasonMaping),
            'submitted_date' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            'edmingle_batch_name' => $this->student->enrollments->isEmpty() ? [] : $this->student?->enrollments?->pluck('edmingleBatch.edmingle_batch_name')->filter()->toArray(),
        ];
    }

    private function getReason($classCSATFormReasonMaping){
        $final_result = [];
        foreach($classCSATFormReasonMaping as $value){
            $reasons = ClassCSATFormReason::where('id', $value->reason_id)->first();
            array_push($final_result, [
                'id' => $reasons->id,
                'question' => $reasons->question
            ]);
        }
        return $final_result;
    }
}
