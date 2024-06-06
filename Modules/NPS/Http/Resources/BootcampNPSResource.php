<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class BootcampNPSResource extends JsonResource
{

    public function toArray($request)
    {
        return [

            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'bootcamp_id',
                    'bootcamp_name',
                    'nps',
                    'totalStudents',
                    'totalNpsSubmitted'
                ])
            )
        ];
    }

}
