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

        // Rename 'title' to 'name' and remove 'title'
        $data['name'] = $data['title'];
        unset($data['title']);

        // Add 'total_members' to the response data
        $data['count'] = $totalMembers;

        // Replace 'id' with 'team_id' as 'id'
        if (isset($data['team_id'])) {
            $data['id'] = $data['team_id'];
            unset($data['team_id']);
        }

        return $data;
    }
}
