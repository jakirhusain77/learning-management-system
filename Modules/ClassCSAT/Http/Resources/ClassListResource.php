<?php

namespace Modules\ClassCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\ClassCSAT\Http\Resources\ClassCSATCourseResource;
use Modules\ClassCSAT\Http\Controllers\ClassCSATController;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;

class ClassListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'class_name',

                ])
            ),
        ];
    }
}
