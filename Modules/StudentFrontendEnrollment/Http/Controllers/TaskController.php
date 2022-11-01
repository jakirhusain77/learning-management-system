<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Modules\Course\Entities\Course;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskCommentStudentRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateProjectTaskRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateTaskColumnFrontendRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaskController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    public function index($course_id, $batch_id)
    {
        $project = Project::query()
            ->where('course_id', $course_id)
            ->where('batch_id', $batch_id)
            ->first();
        if ($project) {
            $params = [$project->kan_group_id, auth()->user()->kanboard_id];
            $isMember = $this->isGroupMember($params);
            if ($isMember['result']) {
                $data['columns'] = $this->getColumns(
                    $project->kan_project_id
                )->json();

                $data['projectDetails'][] = [
                    'kan_group_id' => $project->kan_group_id,
                    'kan_project_id' => $project->kan_project_id,
                    'name' => $project->name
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
                            $data['tasks']['result'][$keys]['category_name'] =
                                $getkdCatName['result']['name'];
                        } else {
                            $data['tasks']['result'][$keys][
                                'category_name'
                            ] = null;
                        }

                        $data['tasks']['result'][$keys]['date_due'] = date(
                            'dS M,Y',
                            $vals['date_due']
                        );

                        $params = [
                            'jsonrpc' => '2.0',
                            'method' => 'getAllTaskFiles',
                            'id' => time(),
                            'params' => ['task_id' => $vals['id']]
                        ];

                        $getFile = Http::withBasicAuth(
                            env('KANBOARD_USERNAME'),
                            env('KANBOARD_SECRET')
                        )
                            ->post(
                                'http://kanboard.lawsikho.in/jsonrpc.php',
                                $params
                            )
                            ->json();

                        if ($getFile['result']) {
                            $data['tasks']['result'][$keys]['downloadLink'] =
                                $getFile['result'];
                        } else {
                            $data['tasks']['result'][$keys][
                                'downloadLink'
                            ] = null;
                        }
                    }
                }
                return [
                    'data' => $data,
                    'status' => 1
                ];
            } else {
                return [
                    'status' => 1,
                    'data' => [],
                    'error' => "Don't have kanboard project access."
                ];
            }
        } else {
            return [
                'status' => 1,
                'data' => [],
                'error' => "Don't have kanboard access."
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
                'status' => 1,
                'data' => [],
                'error' => 'kanboard getTask api is not working'
            ];
        }
        try {
            $comments = $this->getAllComments($taskId)->json('result');
        } catch (RequestException $e) {
            return [
                'status' => 1,
                'data' => [],
                'error' => 'kanboard getAllComments api is not working'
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
     * @param $fileId
     * @return JsonResponse|BinaryFileResponse
     */
    public function download_attachment($fileId)
    {
        try {
            $fileResponse = $this->getTaskFile($fileId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard getTaskFile api is giving error',
                500
            );
        }

        if ($fileResponse->json('result') === false) {
            return response()->json([
                'status' => 'error',
                'message' => 'File not found'
            ]);
        }

        try {
            $response = $this->downloadTaskFile($fileId);
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard downloadTaskFile api is giving error',
                500
            );
        }

        $fileName = $fileResponse->json('result')['name'];

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$fileName}");

        file_put_contents(
            $localFileName,
            base64_decode($response->json('result'))
        );
        return response()
            ->download($localFileName)
            ->deleteFileAfterSend(true);
    }

    /**
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function show_task($taskId): mixed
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
            if ($response['project_id']) {
                $kdGetProjectName = [
                    'project_id' => $response['project_id']
                ];
                $getkdProjectName = $this->getProject($kdGetProjectName);
                $project_name = $getkdProjectName['result']['name'];

                $project = Project::query()
                    ->where('kan_project_id', $response['project_id'])
                    ->firstOrFail();
            }

            // task status
            $task_status = null;
            if ($response['column_id']) {
                $column_data = $this->getColumn($response['column_id'])->json();
                if ($column_data['result']['title']) {
                    $task_status = $column_data['result']['title'];
                }
            }
        } catch (RequestException $e) {
            return [
                'status' => 1,
                'data' => [],
                'error' => 'kanboard getTask api is not working'
            ];
        }
        try {
            $comments = $this->getAllComments($taskId)->json('result');
        } catch (RequestException $e) {
            return [
                'status' => 1,
                'data' => [],
                'error' => 'kanboard getAllComments api is not working'
            ];
        }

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
                    ProjectTaskStudentFiles::query()
                        ->where('file_name', '=', $file['name'])
                        ->first()
                )
            ) {
                $studentFiles->push([
                    'id' => $file['id'],
                    'name' => $file['name'],
                    'path' => route(
                        'student.projects.tasks.download_attachment',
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
                        'student.projects.tasks.download_attachment',
                        $file['id']
                    ),
                    'uploadBy' => $file['user_name'],
                    'date' => $file['date']
                ]);
            }
        });

        $final_comment = [];
        if (count($comments) > 0) {
            foreach ($comments as $value) {
                $final_comment[] = [
                    'id' => $value['id'],
                    'date_creation' => $value['date_creation'],
                    'task_id' => $value['task_id'],
                    'user_id' => $value['user_id'],
                    'username' => $value['name'],
                    'comment' => $value['comment']
                ];
            }
        }

        $task = Arr::add($response, 'category_name', $category_name);
        $task = Arr::add($task, 'course_id', $project->course_id);
        $task = Arr::add($task, 'course_name', $project->course->course_name);
        $task = Arr::add($task, 'batch_id', $project->batch_id);
        $task = Arr::add($task, 'batch_name', $project->batch->batch_date);
        $task = Arr::add($task, 'status', $task_status);
        $task = Arr::add($task, 'project_name', $project_name);
        $task = Arr::add($task, 'comment', $final_comment);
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
            'course_id',
            'course_name',
            'batch_id',
            'batch_name',
            'status',
            'comment',
            'time_estimated',
            'admin_attachments',
            'student_attachments'
        ]);

        return response()->json([
            'data' => $task,
            'status' => 'success',
            'meta' => [
                'course' => $project->course->course_name,
                'batch' => $project->batch->batch_date,
                'project' => $project->name
            ]
        ]);
    }

    public function taskColumnChange(
        UpdateTaskColumnFrontendRequest $request,
        $taskId
    ) {
        try {
            $response = $this->getTask($taskId)->json('result');
            // project
            if ($response['project_id']) {
                $project = Project::where(
                    'kan_project_id',
                    $response['project_id']
                )->first();
                if ($project) {
                    $update = $this->changeTaskColumnFromFrontend(
                        $request,
                        $project,
                        $taskId
                    );
                    if ($update) {
                        return [
                            'status' => 'success',
                            'message' => 'Column Change Successful'
                        ];
                    } else {
                        return response(
                            [
                                'status' => 'error',
                                'message' =>
                                    'Column change unsuccessful! Please try again'
                            ],
                            422
                        );
                    }
                }
            }
        } catch (RequestException $e) {
            return [
                'status' => 1,
                'data' => [],
                'error' => 'kanboard getTask api is not working'
            ];
        }
    }

    public function add_task_comment_student(
        StoreTaskCommentStudentRequest $request,
        $taskId
    ) {
        try {
            $response = $this->getTask($taskId)->json('result');
            // project
            if ($response['project_id']) {
                $project = Project::where(
                    'kan_project_id',
                    $response['project_id']
                )->first();
                if ($project) {
                    $update = $this->storeCommentStudent(
                        $request,
                        $project,
                        $taskId
                    );
                    if ($update) {
                        return [
                            'status' => 'success',
                            'message' => 'commenting successful'
                        ];
                    }

                    return response(
                        [
                            'status' => 'error',
                            'message' =>
                                'Commenting unsuccessful! Please try again'
                        ],
                        422
                    );
                }
            }
        } catch (RequestException $e) {
            return response(
                [
                    'status' => 'error',
                    'message' => 'kanboard getTask api is not working'
                ],
                422
            );
        }
    }

    public function getProjectByCourse(Course $course)
    {
        $projects = Project::query()
            ->whereRelation(
                'course',
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    fn(Builder $builder) => $builder
                        ->where('course_id', $course->id)
                        ->where('student_id', auth()->user()->id)
                )
            )
            ->get();

        $batches = auth('student')
            ->user()
            ?->enrollments()
            ->whereNotNull('batch_id')
            ->get(['id', 'course_id', 'batch_id'])
            ->pluck('batch_id')
            ->unique()
            ->values()
            ->toArray();

        $results = $projects
            ->filter(function ($value) use ($batches) {
                return in_array($value->batch_id, $batches, false);
            })
            ->map(
                fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name
                ]
            );

        if ($results->count() > 0) {
            return [
                'status' => 'success',
                'data' => $results->values()
            ];
        }

        return [
            'status' => 'error',
            'data' => []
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
