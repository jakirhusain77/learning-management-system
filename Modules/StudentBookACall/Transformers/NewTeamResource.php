<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

class NewTeamResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $data = parent::toArray($request);

        // Calculate the total members from the comma-separated string
        $teamMembers = isset($this->team_members) ? explode(',', $this->team_members) : [];
        $totalMembers = count($teamMembers);

        // Merge the total members count into the response data
        return array_merge($data, [
            'count' => $totalMembers
        ]);
    }
}
