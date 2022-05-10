<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;

class ClassResource extends JsonResource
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
                    'zoom_uuid',
                    'zoom_password',
                    'RecurrenceData',
                    'created_by',
                    'updated_by',
                    'zoom_auto_recording',
                    'zoom_host_video',
                    'zoom_mute_upon_entry',
                    'updated_by',
                ])
            ),
            "occurrence" => $this->classOccurranceDate,
            "course" =>app(ClassCSATController::class)->getCourseBatch($this->classCourse),
            "packages" => ClassPackageResource::make($this->classPackage),
            "expert" => ClassExpertResource::collection($this->classExpert),
            "host" => ClassHostResource::collection($this->classHost),
            "topic & type" => ClassTopicAndTypeResource::collection($this->classTopicAndType)
        ];
    }
}
