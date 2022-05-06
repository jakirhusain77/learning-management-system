<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
class ClassParticipantsResource extends JsonResource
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
                    'student_id',
                    'created_at',
                    'updated_at',
                   
                ])
            ),
            'student' => $this->student->only(['id','full_name','email'])
        ];
    }
}
