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
        $slug = null;


         if ($this->meeting_id != null) {
            $isAccepted = $this->meeting_status == 'pending' ? "no" : "yes";
            if ($isAccepted === 'yes') {
                $slug = $this->getUserName($id);
            }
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
                    'calendly_link'
                ])
            ),
            'role' => $this->getRoleNames()[0],
            'job_roles' => JobRoleMappingResource::collection($this->job_roles),
            'country' => $this->country?->only('id', 'short', 'name', 'phone_code'),
            'is_instructor' => $this->meeting_id ? true : false,
            'alternativeEmail' => $this->emails?->pluck('email')->first(),
            'isAccepted' => $isAccepted,
            'meeting_email' => $this->meeting_email,
            'scheduling_app_slug' => $slug
        ];
    }

    public function getUserName($id)
    {
        // Fetch the meeting_id of the user
        $meetingId = User::where('id', $id)->value('meeting_id');

        // If the user does not have a meeting_id, return null
        if (is_null($meetingId)) {
            return null;
        }

        // Define the third-party API URL and the endpoint to fetch the user by ID
        $baseApiUrl = env('MEETING_API_BASE_URL');
        $apiEndpoint = $baseApiUrl . 'users/' . $meetingId;

        try {
            // Make a GET request to the third-party API
            $response = Http::get($apiEndpoint);

            // Check if the request was successful
            if ($response->successful()) {
                // Get the full user data
                $userData = $response->json();

                // Extract the username from the response
                $userName = $userData['name'] ?? null;

                // Return the full URL if the username exists
                return $userName ? env('REDIRECT_URL') . $userName : null;
            } else {
                // Return null if the API call was not successful
                return null;
            }
        } catch (\Exception $e) {
            // Return null if an exception occurred
            return null;
        }
    }
}
