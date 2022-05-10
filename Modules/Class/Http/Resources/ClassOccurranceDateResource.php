<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ClassParticipants;

class ClassOccurranceDateResource extends JsonResource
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
            'server_time' => date('Y-m-d H:i:s'),
            'class_status' => $this->classes->status == 0 ? 'Cancelled' : ($this->class_end < date('Y-m-d H:i:s') ? 'Completed' : 'Active'),
            'attended' => ClassParticipants::query()
                            ->where('class_occurrance_date_id',$this->id)
                            ->where('is_attended',ClassParticipants::ATTENDED)
                            ->count(),
            'absent' => ClassParticipants::query()
                            ->where('class_occurrance_date_id',$this->id)
                            ->where('is_attended',ClassParticipants::ABSENT)
                            ->count(),
            'pending' => ClassParticipants::query()
                            ->where('class_occurrance_date_id',$this->id)
                            ->where('is_attended',ClassParticipants::PENDING)
                            ->count(),                
            "class_details" => ClassResource::make($this->classes)
        ];
    }
}
