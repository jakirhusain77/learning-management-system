<?php

namespace Modules\ProjectManagement\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Notifications\MentorAddedToProject;

trait ProjectTrait
{
    use kanboardTrait;

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->projectRepo->allWithFiltersWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->projectRepo->allWithFiltersCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->projectRepo->allWithFiltersCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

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
                $mentor->notify(new MentorAddedToProject($project->fresh()));
            });
        }
    }

    /**
     * @param Project $project
     * @return JsonResponse
     * @throws RequestException
     */
    public function categoriesIndex(Project $project): JsonResponse
    {
        return apiResponse([
            'project_categories' => $this->getAllCategories(
                $project->kan_project_id
            )->json('result')
        ]);
    }

    public function categoriesArray(Project $project)
    {
        $collection = collect(
            $this->getAllCategories($project->kan_project_id)->json('result')
        )->whereIn('id', request('category_id'));

        return apiResponse([
            'project_categories' => $collection
        ]);
    }

    /**
     * @param Project $project
     * @return JsonResponse
     * @throws RequestException
     */
    public function groupStudentsIndex(Project $project): JsonResponse
    {
        $response = $this->getGroupMembers($project->kan_group_id);
        return apiResponse([
            'members' => $response->json('result')
        ]);
    }

    public function studentsArray(Project $project)
    {
        $collection = collect(
            $this->getGroupMembers($project->kan_group_id)->json('result')
        )->whereIn('user_id', request('student_id'));

        return apiResponse([
            'members' => $collection
        ]);
    }

    /**
     * @param Request $request
     * @return mixed
     * @throws RequestException
     */
    public function checkProjectNameDuplecacy(Request $request): mixed
    {
        Validator::make($request->all(), [
            'project_name' => ['required']
        ])->validate();

        if ($request['project_id']) {
            $count = $this->projectRepo->checkDuplicateProjectNameEdit(
                $request['project_id'],
                $request['project_name']
            );
            if ($count) {
                return apiResponse(
                    [],
                    'This project name is already exists.Please try another name',
                    403
                );
            }
            return apiResponse([], 'Successfull', 200);
        }

        $count = $this->projectRepo->checkDuplicateProjectName(
            $request['project_name']
        );
        if ($count) {
            return apiResponse(
                [],
                'This project name is already exists.Please try another name'
            );
        }

        return apiResponse([], 'Successfull', 200);
    }
}
