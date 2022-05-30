<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Arr;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Modules\Enrollment\Entities\Enrollment;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateProjectTaskRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;

class TaskController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    public function index($course_id,$batch_id)
    {
        $project = Project::query()
            ->where('course_id', $course_id)
            ->where('batch_id', $batch_id)
            ->first();
        if ($project) {
            $params = [
                $project->kan_group_id,
                auth()->user()->kanboard_id
            ];
            $isMember = $this->isGroupMember($params);
            if($isMember['result']){
                // try {
                //     return $this->getAllTasks(
                //         $project->kan_project_id,
                //         'assignee:' . $enrollment->student->kanboard_id
                //     )->json();
                // } catch (RequestException $e) {
                //     return apiResponse(
                //         '',
                //         'kanboard getAllTasks api is not working',
                //         'error',
                //         500
                //     );
                // }

                $data['columns'] = $this->getColumns($project->kan_project_id)->json();

                $data['projectDetails'][]= [
                    'kan_group_id' => $project->kan_group_id,
                    'kan_project_id' => $project->kan_project_id,
                    'name' => $project->name,
                ];


                $data['tasks'] = $this->getAllTasks(
                    $project->kan_project_id,
                    'assignee:' . auth()->user()->kanboard_id
                )->json();

                return [
                    'data' => $data,
                    'status' => 1
                ];

            } else {
                return [
                    "status" => 1,
                    "data" => [],
                    "error" => "Don't have kanboard project access."
                ];
            }
        } else {
            return [
                "status" => 1,
                "data" => [],
                "error" => "Don't have kanboard access."
            ];
        }
    }

    /**
     * @param Project $project
     * @param $taskId
     * @return mixed
     */
    public function show(Project $project, $taskId): mixed
    {
        try {
            $response = $this->getTask($taskId)->json('result');
        } catch (RequestException $e) {
            return [
                "status" => 1,
                "data" => [],
                "error" => "kanboard getTask api is not working"
            ];
        }
        try {
            $comments = $this->getAllComments($taskId)->json('result');
        } catch (RequestException $e) {
            return [
                "status" => 1,
                "data" => [],
                "error" => "kanboard getAllComments api is not working"
            ];
            
        }

        $params = [
            'jsonrpc' => '2.0',
            'method' => 'getAllTaskFiles',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];

        $attachments = Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);

        $attachments = json_decode($attachments)->result;

        $task = Arr::add($response, 'comments', $comments);
        $task = Arr::add($task, 'attachments', $attachments);

        return [
            'data' => $task,
            'status' => 1
        ];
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
