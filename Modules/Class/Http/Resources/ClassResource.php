<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ClassResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'created_by',
                    'updated_by',
                    'class_occurrance_date',
                    'class_course',
                    'class_package',
                    'class_expert',
                    'class_host',
                    'class_topic_and_type',
                    'creator'
                ])
            ),
            'zoom_account_details' => is_null(
                $this->zoomUser?->only(['first_name', 'last_name', 'email'])
            )
                ? []
                : [
                    $this->zoomUser?->only(['first_name', 'last_name', 'email'])
                ],
            'occurrence' => ClassReportOccurrenceDataResource::collection(
                $this->classOccurranceDate
            ),
            'course' => $this->classCourse->map(function ($classCourse) {
                $batches = $classCourse->classCourseBatch
                    ->map(function ($classBatch) {
                        return $classBatch->batch?->only(['batch_date']);
                    })
                    ->pluck('batch_date');
                return [
                    'course_name' => $classCourse->course?->course_name,
                    'batch_name' => $batches
                ];
            }),
            'packages' => $this->classPackage?->map(function ($package) {
                return [
                    'id' => $package->package?->id,
                    'name' => $package->package?->name
                ];
            }),
            'expert' => ClassExpertResource::collection($this->classExpert),
            'host' => ClassHostResource::collection($this->classHost),
            'topic_and_type' => ClassTopicAndTypeResource::collection(
                $this->classTopicAndType
            ),
            'created_by' => $this->creator?->only(['id', 'full_name', 'email'])
        ];
    }
}
