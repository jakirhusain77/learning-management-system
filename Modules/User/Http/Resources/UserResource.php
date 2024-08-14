<?php

namespace Modules\User\Http\Resources;

use App\Models\User;
use Modules\Role\Http\Resources\RoleResource;
use Modules\User\Http\Resources\JobRoleMappingResource;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use JsonSerializable;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        $id = $this->id;
        $isAccepted = null;


        if ($this->meeting_id != null) {
            $isAccepted = $this->meeting_status == 'pending' ? "no" : "yes";
        }
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'status',
                    'calendly_link',
                    'meeting_id',
                    'meeting_status',
                    'meeting_link_status'
                ])
            ),
            'role' => $this->getRoleNames()[0],
            'job_roles' => JobRoleMappingResource::collection($this->job_roles),
            'country' => $this->country?->only('id', 'short', 'name', 'phone_code'),
            'is_instructor' => $this->meeting_id ? true : false,
            'alternativeEmail' => $this->emails?->pluck('email')->first(),
            'isAccepted' => $isAccepted,
            'meeting_email' => $this->emails?->pluck('email')->first(),
            'scheduling_app_slug' => null
        ];
    }
}
