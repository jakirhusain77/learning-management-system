<?php

namespace Modules\ProjectManagement\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskCommentRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskFileRequest;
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
                'kanboard get all comments api is giving error',
                500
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

    /**
     * @param StoreTaskFileRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     */
    public function storeTaskFile(
        StoreTaskFileRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        try {
            $response = $this->createTaskFile(
                $project->kan_project_id,
                $taskId,
                $request->file('file')?->getClientOriginalName(),
                base64_encode($request->file('file')?->getContent())
            );
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard createTaskFile api is giving error',
                500
            );
        }

        $this->projectTaskStudentFilesRepo->create([
            'student_id' => auth()->user()->id,
            'file_id' => $response->json('result'),
            'file_name' => $request->file('file')?->getClientOriginalName()
        ]);

        return apiResponse('', 'Task file added successfully');
    }

    /**
     * @param $fileId
     * @return JsonResponse
     */
    public function downloadTaskFiles($fileId): JsonResponse
    {
        try {
            $response = $this->downloadTaskFile($fileId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard downloadTaskFile api is giving error',
                500
            );
        }
        return apiResponse(
            ['file' => $response->json('result')],
            'Task file downloaded successfully'
        );
    }

    /**
     * @param $taskId
     * @param $fileId
     * @return JsonResponse
     */
    public function deleteTaskFile($taskId, $fileId): JsonResponse
    {
        try {
            $response = $this->removeTaskFile($fileId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard removeTaskFile api is giving error',
                500
            );
        }
        return apiResponse('', 'Task file deleted successfully');
    }
}
