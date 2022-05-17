<?php

namespace Modules\ProjectManagement\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskCommentRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateTaskColumnRequest;

trait ProjectTaskTrait
{
    use kanboardTrait;

    /**
     * @param UpdateTaskColumnRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     * @throws RequestException
     */
    public function changeTaskColumn(
        UpdateTaskColumnRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        $this->moveTaskPosition(
            $taskId,
            $project->kan_project_id,
            $request->get('column_id')
        );
        return apiResponse('', 'Task column position changed successfully');
    }

    /**
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     */
    public function indexComment(Project $project, $taskId): JsonResponse
    {
        try {
            $response = $this->getAllComments($taskId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard get all comments api is giving error'
            );
        }
        return apiResponse(['comments' => $response->json('result')]);
    }

    /**
     * @param StoreTaskCommentRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     * @throws RequestException
     */
    public function storeComment(
        StoreTaskCommentRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        $this->createComment(
            $taskId,
            auth()->user()->kanboard_id,
            $request->get('content')
        );
        return apiResponse('', 'Comment created successfully');
    }
}
