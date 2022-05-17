<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Arr;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateProjectTaskRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;

class TaskController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    public function index(Enrollment $enrollment)
    {
        $project = Project::where('course_id', $enrollment->course_id)->where('batch_id', $enrollment->batch_id)->first();
        if($project){
            try{
                return $this->getAllTasks($project->kan_project_id, "assignee:".$enrollment->student->kanboard_id)->json();
            }
            catch (RequestException $e) {
                return apiResponse(
                    '',
                    'kanboard getAllTasks api is not working',
                    'error',
                    500
                );
            }
        }
    }

    /**
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     * @throws RequestException
     */
    public function show(Project $project, $taskId): JsonResponse
    {
        $response = $this->getTask($taskId)->json('result');
        $comments = $this->getAllComments($taskId)->json('result');

        $task = Arr::add($response, 'comments', $comments);
        return apiResponse(['task' => $task]);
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

        if ($request->has('attachment')) {
            $this->removeAllTaskFiles($taskId);

            $this->createTaskFile(
                $response->json('result.project_id'),
                $taskId,
                $request->file('attachment')?->getClientOriginalName(),
                base64_encode($request->file('attachment')?->getContent())
            );
        }

        return apiResponse('', 'Task updated successfully');
    }
}
