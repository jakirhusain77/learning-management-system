<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Class\Http\Resources\ClassResource;

class LatestFiveClassResourse extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        date_default_timezone_set('Asia/Kolkata');
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    "class_id",
                    "occurrence_id",
                    "uuid",
                    "zoom_sync",
                    "job_id",
                    "manual_sync",

                ])
            ),            
            "class_details" => ClassResource::make($this->classes)
        ];
    }

}
