<?php

namespace Modules\ProjectManagement\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Modules\ProjectManagement\Emails\Tasks\TaskInQueueMailToAdmin;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreProjectTaskRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateProjectTaskRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;
use Modules\ProjectManagement\Jobs\StudentTaskCreationJob;
use Modules\ProjectManagement\Notifications\ProjectTaskCreationStarted;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectTaskStudentFilesRepositoryInterface;

class ProjectTaskController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    public function __construct(
        protected ProjectTaskStudentFilesRepositoryInterface $projectTaskStudentFilesRepo,
        protected ProjectRepositoryInterface $projectRepository
    ) {
    }

    /**
     * @param Project $project
     * @return JsonResponse
     */
    public function index(Project $project): JsonResponse
    {
        $userId = !is_null(request('user_id')) ? request('user_id') : '';
        $columnId = !is_null(request('column_id')) ? request('column_id') : '';
        $categoryId = !is_null(request('category_id'))
            ? request('category_id')
            : '';
        $query =
            'assignee:' .
            $userId .
            ' column:' .
            $columnId .
            ' category:' .
            $categoryId;
        try {
            $getAllTasksResponse = collect(
                $this->getAllTasks($project->kan_project_id, $query)->json(
                    'result'
                )
            );
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard getAllTasks api is not working',
                'error',
                500
            );
        }
        try {
            $getColumnsResponse = collect(
                $this->getColumns($project->kan_project_id)->json('result')
            );
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard getAllTasks api is not working',
                'error',
                500
            );
        }
        $tasks = collect();
        $getColumnsResponse->map(function ($column) use (
            $getAllTasksResponse,
            $tasks
        ) {
            $filteredTasks = $getAllTasksResponse
                ->where('column_id', '=', $column['id'])
                ->values()
                ->all();
            $tasks->push([
                $column['title'] => [
                    'id' => $column['id'],
                    'tasks' => $filteredTasks
                ]
            ]);
        });

        return apiResponse([
            'tasks' => $tasks->all(),
            'meta' => [
                'project' => ['id' => $project->id, 'name' => $project->name],
                // 'course_name' => $project->course->course_name,
                'course' => [
                    'id' => $project->course->id,
                    'name' => $project->course->course_name
                ],
                // 'batch_name' => $project->batch->batch_date,
                'batch' => [
                    'id' => $project->batch->id,
                    'name' => $project->batch->batch_date
                ]
            ]
        ]);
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
        $category_name = null;
        $creator_name = null;
        $assignee_name = null;
        if ($response) {
            if ($response['category_id'] > 0) {
                $kdGetCatName = [
                    'category_id' => $response['category_id']
                ];
                $getkdCatName = $this->getCategory($kdGetCatName);
                $category_name = $getkdCatName['result']['name'];
            }
            // get user
            $user = $this->getUser($response['creator_id'])->json('result');
            $creator_name = $user['name'] ?? 'Admin';

            $assignee = $this->getUser($response['owner_id'])->json('result');
            if ($assignee) {
                $assignee_name = $assignee['name'];
            }
        }
        $response = Arr::add($response, 'category_name', $category_name);
        $response = Arr::add($response, 'creator_name', $creator_name);
        $response = Arr::add($response, 'assignee_name', $assignee_name);
        $comments = $this->getAllComments($taskId)->json('result');
        $taskFilesResponse = collect(
            $this->getAllTaskFiles($taskId)->json('result')
        );
        $adminFiles = collect();
        $studentFiles = collect();
        $taskFilesResponse->map(function ($file) use (
            $studentFiles,
            $adminFiles
        ) {
            if (
                !is_null(
                    $this->projectTaskStudentFilesRepo->find(
                        'file_name',
                        $file['name']
                    )
                )
            ) {
                $studentFiles->push([
                    'id' => $file['id'],
                    'name' => $file['name'],
                    'path' => route(
                        'projects.tasks.files.download',
                        $file['id']
                    ),
                    'uploadBy' => $file['user_name'],
                    'date' => $file['date']
                ]);
            } else {
                $adminFiles->push([
                    'id' => $file['id'],
                    'name' => $file['name'],
                    'path' => route(
                        'projects.tasks.files.download',
                        $file['id']
                    ),
                    'uploadBy' => $file['user_name'],
                    'date' => $file['date']
                ]);
            }
        });
        $task = Arr::add($response, 'comments', $comments);
        $task = Arr::add(
            $task,
            'admin_attachments',
            $adminFiles->values()->all()
        );
        $task = Arr::add(
            $task,
            'student_attachments',
            $studentFiles->values()->all()
        );

        return apiResponse(['task' => $task]);
    }

    /**
     * @param StoreProjectTaskRequest $request
     * @param Project $project
     * @return JsonResponse
     * @throws RequestException
     */
    public function store(
        StoreProjectTaskRequest $request,
        Project $project
    ): JsonResponse {
        if (
            $request->has('student_ids') &&
            !$request->has('all_students') &&
            count($request->get('student_ids')) > 0
        ) {
            if ($request->has('attachment')) {
                $request->request->add([
                    'fileName' => $request
                        ->file('attachment')
                        ?->getClientOriginalName(),
                    'fileContent' => base64_encode(
                        $request->file('attachment')?->getContent()
                    )
                ]);
            }

            $request->request->add([
                'creator_id' => auth()->user()->kanboard_id,
                'project_id' => $project->kan_project_id
            ]);

            //            //             Notify admin that task creation is started
            //            User::query()
            //                ->first()
            //                ?->notify(new ProjectTaskCreationStarted());

            StudentTaskCreationJob::dispatch(
                auth()->user(),
                $request->except(['attachment']),
                $project
            );

            return apiResponse(
                '',
                'Task creation started successfully',
                statusCode: 201
            );
        }
        if ($request->has('all_students')) {
            if ($request->has('attachment')) {
                $request->request->add([
                    'fileName' => $request
                        ->file('attachment')
                        ?->getClientOriginalName(),
                    'fileContent' => base64_encode(
                        $request->file('attachment')?->getContent()
                    )
                ]);
            }

            $members = collect(
                $this->getGroupMembers($project->kan_group_id)->json('result')
            );

            $request['student_ids'] = $members
                ->pluck(['id'])
                ->values()
                ->all();

            $request->request->add([
                'creator_id' => auth()->user()->kanboard_id,
                'project_id' => $project->kan_project_id
            ]);

            //            // Notify admin user that task creation is started
            //            auth()
            //                ->user()
            //                ?->notify(new ProjectTaskCreationStarted());

            StudentTaskCreationJob::dispatch(
                auth()->user(),
                $request->except(['attachment']),
                $project
            );

            Mail::to('admin@ipleaders.in')->send(
                new TaskInQueueMailToAdmin($project)
            );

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
     */
    public function update(
        UpdateProjectTaskRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        try {
            $response = $this->getTask($taskId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard getTask api is not working',
                'error',
                500
            );
        }

        try {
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
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard updateTask api is not working',
                'error',
                500
            );
        }

        if ($request->has('attachment')) {
            try {
                $this->createTaskFile(
                    $response->json('result.project_id'),
                    $taskId,
                    $request->file('attachment')?->getClientOriginalName(),
                    base64_encode($request->file('attachment')?->getContent())
                );
            } catch (RequestException $e) {
                return apiResponse(
                    '',
                    'kanboard createTaskFile api is not working',
                    'error',
                    500
                );
            }
        }

        return apiResponse('', 'Task updated successfully');
    }
}
