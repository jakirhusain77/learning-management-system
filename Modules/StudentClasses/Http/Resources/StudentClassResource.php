<?php

namespace Modules\StudentClasses\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ZoomUsers;
use Modules\Class\Http\Resources\ClassPackageResource;
use Modules\Class\Http\Resources\ClassTopicAndTypeResource;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;

class StudentClassResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'zoom_start_url',
                    'zoom_account',
                    'zoom_uuid',
                    'zoom_password',
                    'RecurrenceData',
                    'created_by',
                    'updated_by',
                    'zoom_auto_recording',
                    'zoom_host_video',
                    'zoom_mute_upon_entry',
                    'updated_by',
                    'class_start'
                ])
            ),
            "course" =>app(ClassCSATController::class)->getCourseBatch($this->classCourse),
            "packages" => ClassPackageResource::make($this->classPackage),
            "topic_and_type" => ClassTopicAndTypeResource::collection($this->classTopicAndType)
        ];
    }
}
