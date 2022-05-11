<?php

namespace Modules\ProjectManagement\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Modules\ProjectManagement\Entities\Project;

trait ProjectTrait
{
    use kanboardTrait;

    /**
     * @param $request
     * @param $project
     * @return void
     */
    public function projectMentorsMapping($request, $project): void
    {
        if ($request->has('mentors') && count($request->get('mentors')) > 0) {
            $mentors = $this->userRepo->allUsersWithAnArray(
                $request->get('mentors'),
                ['id', 'full_name', 'email', 'kanboard_id']
            );

            $mentors->map(function ($mentor) use ($project) {
                if (is_null($mentor['kanboard_id'])) {
                    $createUserResponse = $this->createUser([
                        'username' => $mentor['email'],
                        'name' => $mentor['full_name'],
                        'email' => $mentor['email'],
                        'password' => 'lsmentoradmin'
                    ]);
                    $this->userRepo->update($mentor->id, [
                        'kanboard_id' => $createUserResponse->json('result')
                    ]);
                }
                $this->projectMentorRepo->create([
                    'project_id' => $project->fresh()->id,
                    'mentor_id' => $mentor['id']
                ]);
            });
        }
    }
}
