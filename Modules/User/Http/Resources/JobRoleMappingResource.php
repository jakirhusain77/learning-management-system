<?php

namespace Modules\User\Http\Resources;

use Modules\JobRole\Http\Resources\JobRoleResource;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class JobRoleMappingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
  public function toArray($request)
    {
        // print_r($this->request);
        // die(__FILE__.":".__LINE__);

        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'job_role_id'
                ])
            ),
            'job_role' => JobRoleResource::make($this->job_role)
        ];
    }
}
