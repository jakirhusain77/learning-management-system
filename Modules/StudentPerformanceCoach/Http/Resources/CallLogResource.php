<?php

namespace Modules\StudentPerformanceCoach\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\Student\Entities\Student;

class CallLogResource extends JsonResource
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
            'id' => $this->id,
            'comment' => $this->description,
            'name' => $this->getName($this->causer_type, $this->causer_id),
            'bookSlotOn' => $this->properties ? $this->properties['bookSlotOn'] ?? null : null,
            'dateTime' => date('Y-m-d H:i', strtotime($this->created_at)),
        ];
    }

    private function getName($causer_type, $causer_id){
        if(!is_null($causer_type) && !is_null($causer_id)){
            if($causer_type == "App\Models\User"){
                return User::where('id', $causer_id)->first()?->full_name;
            }
            return Student::where('id', $causer_id)->first()?->full_name;
        }
    }
}