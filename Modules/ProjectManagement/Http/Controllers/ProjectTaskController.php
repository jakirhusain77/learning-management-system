<?php

namespace Modules\ProjectManagement\Http\Controllers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreProjectTaskRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateProjectTaskRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Jobs\StudentTaskCreationJob;

class ProjectTaskController extends Controller
{
    use kanboardTrait;

    /**
     * @param StoreProjectTaskRequest $request
     * @param Project $project
     * @throws RequestException
     */
    public function store(StoreProjectTaskRequest $request, Project $project)
    {
        if (
            $request->has('student_ids') &&
            count($request->get('student_ids')) > 0
        ) {
            //            if ($request->has('attachment')) {
            //                $fileName = $request->file('attachment')
            //                    ?->getClientOriginalName();
            //                $request->file('attachment')?->storeAs(
            //                    'public/project/task/temp/files',
            //                    $fileName
            //                );
            //                $request->request->add(['fileName' => $fileName]);
            //            }

            $request->request->add([
                'creator_id' => auth()->user()->kanboard_id,
                'project_id' => $project->kan_project_id
            ]);

            StudentTaskCreationJob::dispatch($request->except(['attachment']));

            return apiResponse(
                '',
                'Task creation started successfully',
                statusCode: 201
            );
        }
        return apiResponse(
            '',
            'There is no student to create task',
            'error',
            statusCode: 422
        );
    }

    /**
     * @param UpdateProjectTaskRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     * @throws RequestException
     */
    public function update(
        UpdateProjectTaskRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        $response = $this->getTask($taskId);

        $this->updateTask(
            $taskId,
            $request->get('name'),
            $request->has('description')
                ? $request->get('description')
                : $response->json('result.description'),
            $request->has('category_id')
                ? $request->get('category_id')
                : $response->json('result.category_id'),
            $request->get('time_estimate')
        );

        return apiResponse('', 'Task updated successfully');
    }
}
