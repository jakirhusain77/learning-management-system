<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ClassResourceForOccurrenceDate extends JsonResource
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
                    'id',
                    'class_name',
                    'duration',
                    'recommended_reading',
                    'status',
                    'zoom_id',
                    'zoom_uuid',
                    'zoom_start_url',
                    'zoom_join_url',
                    'zoom_password',
                    'schedule_changed',
                    'zoom_host_video',
                    'zoom_mute_upon_entry',
                    'request_permission_to_unmute_participants',
                    'zoom_auto_recording',
                    'zoom_account',
                    'RecurrenceData'
                ])
            ),
            'zoom_account_details' => is_null(
                $this->zoomUser?->only(['first_name', 'last_name', 'email'])
            )
                ? []
                : [
                    $this->zoomUser?->only(['first_name', 'last_name', 'email'])
                ],
            'occurrence' => $this->classOccurranceDate,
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
