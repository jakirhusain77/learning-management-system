<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class LibraryNPSResource extends JsonResource
{

    public function toArray($request)
    {
        return [

            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'package_id',
                    'package_name',
                    'nps',
                    'totalStudents',
                    'totalNpsSubmitted'
                ])
            )
        ];
    }

}
