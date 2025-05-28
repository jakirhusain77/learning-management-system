<?php

namespace Modules\StudentBookACall\Transformers;

use App\Models\User;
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
        $teamMembers = isset($this->team_members) ? explode(',', $this->team_members) : [];
        return [
            'id' => $this->team_id,
            'name' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status,
            'teamMembers' => $this->teammambers($teamMembers),
            'count' => count($teamMembers),
            'type' => 'Team Event',
            'description' => $this->description ?? null,
            'organizationId' => $this->organizationId ?? null
        ];
    }



    private function teammambers($teamMembers): array
    {
        $members = [];

        foreach ($teamMembers as $member) {

            $localUser = User::where('meeting_id', $member)->first();
           //  \Log::info($localUser);
            if($localUser){
                $members[] =  [
                    'id' => $localUser ? $localUser->id : null,
                    'meeting_id' => $localUser->meeting_id ,
                    'name' => $localUser->full_name,
                    'email' => $localUser->email,
                ];
            }
        }
        return $members;

    }
}
