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
use Modules\StudentTasks\Http\Controllers\StudentTasksController;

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

                if ($data['tasks']['result']) {
                    foreach ($data['tasks']['result'] as $keys => $vals) {

                        if ($vals['category_id'] > 0) {
                            $kdGetCatName = [
                                'category_id' => $vals['category_id']
                            ];
                            $getkdCatName = $this->getCategory($kdGetCatName);
                            $data['tasks']['result'][$keys]['category_name'] = $getkdCatName['result']['name'];
                        } else {
                            $data['tasks']['result'][$keys]['category_name'] = null;
                        }

                        $data['tasks']['result'][$keys]['date_due'] = date("dS M,Y", $vals['date_due']);
                        
                        $params = [
                            'jsonrpc' => '2.0',
                            'method' => 'getAllTaskFiles',
                            'id' => time(),
                            'params' => ['task_id' => $vals['id']]
                        ];
                
                        $getFile = Http::withBasicAuth(
                            env('KANBOARD_USERNAME'),
                            env('KANBOARD_SECRET')
                        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params)->json();
                        
                        if ($getFile['result']) {
                            $data['tasks']['result'][$keys]['downloadLink'] = $getFile['result'];
                        } else {
                            $data['tasks']['result'][$keys]['downloadLink'] = Null;
                        }
                    }
                }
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
     * @param Project $project
     * @param $taskId
     * @return mixed
     */
    public function show_task(Project $project, $taskId): mixed
    {
        try {
            $response = $this->getTask($taskId)->json('result');
            // category
            if ($response['category_id'] > 0) {
                $kdGetCatName = [
                    'category_id' => $response['category_id']
                ];
                $getkdCatName = $this->getCategory($kdGetCatName);
                $category_name = $getkdCatName['result']['name'];
            } else {
                $category_name = null;
            }
            // project
            if($response['project_id']){
                $kdGetProjectName = [
                    'project_id' => $response['project_id']
                ];
                $getkdProjectName = $this->getProject($kdGetProjectName);
                $project_name = $getkdProjectName['result']['name'];
            }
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

        // comment
        // $comments = Arr::only($comments, [
        //     'id',
        //     'date_creation',
        //     'task_id',
        //     'user_id',
        //     'username',
        //     'comment'
        // ]);
        // return $comments;

        $task = Arr::add($response, 'category_name', $category_name);
        $task = Arr::add($task, 'project_name', $project_name);
        $task = Arr::add($task, 'comment', $comments);
        $task = Arr::add($task, 'attachments', $attachments);
        $task = Arr::only($task, [
            'id',
            'title',
            'description',
            'date_creation',
            'date_completed',
            'date_due',
            'color_id',
            'project_id',
            'project_name',
            'category_name',
            'comment',
            'time_estimated',
            'attachments'
        ]);

        return [
            'data' => $task,
            'status' => 'success',
            'meta' => [
                'course' => 'M&A Course',
                'batch' => 'DEC-01-2022',
                'project' => 'cipp project'
            ]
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
