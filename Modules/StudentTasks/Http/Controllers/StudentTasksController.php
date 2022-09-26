<?php

namespace Modules\StudentTasks\Http\Controllers;

use Arr;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;
use Modules\StudentTasks\Entities\StudentTaskFileMapping;
use Symfony\Component\Console\Input\Input;

class StudentTasksController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    private EnrollmentRepositoryInterface $enrollRepo;

    public function __construct(EnrollmentRepositoryInterface $enrollRepo)
    {
        $this->enrollRepo = $enrollRepo;
    }

    /**
     * @param Course $course
     * @param $projectId
     * @return JsonResponse|void
     */
    public function index(Course $course, $projectId)
    {
        $project = Project::query()
            ->where('id', $projectId)
            ->where('course_id', $course->id)
            ->with(['batch'])
            ->firstOrFail();

        if ($project) {
            try {
                $getAllTasksResponse = collect(
                    $this->getAllTasks(
                        $project->kan_project_id,
                        'assignee:' .
                        auth('student')->user()->kanboard_id .
                        ' ' .
                        request('search') ??
                        ''
                    )->json('result')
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
                    'kanboard getColumns api is not working',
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

            return response()->json([
                'status' => 'success',
                'data' => $tasks->all(),
                'meta' => [
                    'course' => $course->course_name,
                    'batch' => $project->batch?->batch_date,
                    'project' => $project->name,
                    'package' => null,
                    'bootcamp' => null
                ]
            ]);
        }
    }

    /**
     * @return JsonResponse
     */
    public function defaultCourseProject(): JsonResponse
    {
        $enrollments = auth('student')
            ->user()
            ?->enrollments()
            ->get(['id', 'course_id', 'batch_id']);

        $project = Project::query()
            ->whereIn(
                'course_id',
                $enrollments->unique('course_id')->pluck('course_id')
            )
            ->whereIn('batch_id', $enrollments->pluck('batch_id'))
            ->with(['course'])
            ->orderByDesc('id')
            ->first();

        if ($project) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'courseId' => $project->course->id,
                    'courseName' => $project->course->course_name,
                    'projectId' => $project->id,
                    'projectName' => $project->name
                ]
            ]);
        }

        
        return response()->json([
            'status' => 'success',
            'data' => []
        ]);
    }

    //    public function index()
    //    {
    //        $enrollments = Enrollment::query()
    //            ->where('student_id', auth()->user()->id)
    //            ->get(['course_id', 'batch_id'])
    //            ->toArray();
    //        $data = [];
    //        foreach ($enrollments as $key => $enrollment) {
    //            $project = Project::where('course_id', $enrollment['course_id'])
    //                ->where('batch_id', $enrollment['batch_id'])
    //                ->first();
    //            if ($project) {
    //                $data[$key]['tasks'] = $this->getAllTasks(
    //                    $project->kan_project_id,
    //                    'assignee:' . auth()->user()->kanboard_id
    //                )->json();
    //
    //                $data[$key]['columns'] = $this->getColumns(
    //                    $project->kan_project_id,
    //                    'assignee:' . auth()->user()->kanboard_id
    //                )->json();
    //
    //                $data[$key]['projectDetails'] = [
    //                    'name' => $project['name'],
    //                    'kan_group_id' => $project['kan_group_id'],
    //                    'kan_project_id' => $project['kan_project_id']
    //                ];
    //            }
    //        }
    //
    //        return [
    //            'data' => $data,
    //            'status' => 1
    //        ];
    //    }

    /**
     * @param Project $project
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function show(Project $project, $taskId): mixed
    {
        $response = $this->getTask($taskId)->json('result');
        $comments = $this->getAllComments($taskId)->json('result');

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
        return ['data' => $task, 'status' => 1];
    }

    /**
     * @return mixed
     * @throws RequestException
     */
    public function moveTaskPosition(): mixed
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $params = [
            'jsonrpc' => '2.0',
            'method' => 'moveTaskPosition',
            'id' => time(),
            'params' => [
                'project_id' => $input['project_id'],
                'task_id' => $input['task_id'],
                'column_id' => $input['column_id'],
                'position' => 1,
                'swimlane_id' => $input['swimlane_id']
            ]
        ];

        $response = Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);

        return ['data' => json_decode($response), 'status' => 1];
    }

    /**
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function getAllComments($taskId): mixed
    {
        $params = [
            'jsonrpc' => '2.0',
            'method' => 'getAllComments',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];

        $comments = Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);

        return json_encode(['data' => json_decode($comments), 'status' => 1]);
    }

    /**
     * @return mixed
     * @throws RequestException
     */
    public function addComment(): mixed
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $response = $this->createComment(
            $input['task_id'],
            auth()->user()->kanboard_id,
            $input['content']
        );

        return json_encode(['data' => json_decode($response), 'status' => 1]);
    }

    /**
     * @param Project $project
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function getAllTaskFiles($taskId): mixed
    {
        $params = [
            'jsonrpc' => '2.0',
            'method' => 'getAllTaskFiles',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];

        $response = Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);
        // return json_decode($response)->result;

        if ($response['result']) {
            // $getFile['result'] = json_decode($response)->result;
            $decoded_response = json_decode($response)->result;
            // return $decoded_response[0]->id;
            foreach ($decoded_response as $key => $value) {
                $count = StudentTaskFileMapping::where(
                    'student_id',
                    auth('student')->user()->id
                )
                    ->where('file_name', $value->name)
                    ->count();
                if ($count > 0) {
                    $decoded_response[$key]->studentFile = true;
                } else {
                    $decoded_response[$key]->studentFile = false;
                }
                $decoded_response[$key]->downloadLink = Storage::path(
                    'uploads/tasks/' . $decoded_response[$key]->name
                );
                $getFile['result'] = $decoded_response;
            }
        } else {
            $getFile['result'] = null;
        }

        $res = ['status' => 1, 'data' => $getFile['result']];

        // $db_response = StudentTaskFileMapping::where('student_id', auth('student')->user()->id)->get();
        // return $db_response;

        return $res;
    }

    /**
     * @param Request $request
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function addAttachments(Request $request, $task_id): mixed
    {
        $request->validate([
            'uploadfile' => 'required|mimes:pdf,doc,docx|max:2048'
        ]);

        $studentFileName = Str::random(8) . '_' . $_FILES['uploadfile']['name'];

        $response = $this->createTaskFile(
            $request['projectId'],
            $task_id,
            $studentFileName,
            base64_encode(file_get_contents($_FILES['uploadfile']['tmp_name']))
        );

        if ($response) {
            if ($_FILES['uploadfile']['name'] != '') {
                $file = $request->file('uploadfile');
                $fileName = $studentFileName;
                $type = $file->getClientMimeType();
                $size = $file->getSize();

                $file->storeAs('uploads/tasks/', $fileName, 'public');

                // $data['client_name'] = $file->getClientOriginalName();
                // $data['file_ext'] = $file->getClientOriginalExtension();
                // $data['file_name'] = $fileName;
                // $data['file_path'] = asset('storage/uploads/tasks/');
                // $data['file_size'] = $file->getSize();
                // $data['file_type'] = $file->getClientMimeType();
                // $data['full_path'] = asset(
                //     'storage/uploads/tasks/' . $fileName
                // );
                // $data['orig_name'] = $file->getClientOriginalName();

                // $data['raw_name'] = $fileName;
                $student_task_file_mapping = new StudentTaskFileMapping();
                $student_task_file_mapping->student_id = auth(
                    'student'
                )->user()->id;
                $student_task_file_mapping->file_name = asset(
                    'storage/uploads/tasks/' . $fileName
                );
                $student_task_file_mapping->save();
            }
        }

        return json_encode([
            'data' => json_decode($response)->result,
            'status' => 1
        ]);
    }

    /**
     * @param Request $request
     * @param $taskId
     * @return mixed
     * @throws RequestException
     */
    public function addAttachmentsStudent(Request $request, $task_id): mixed
    {
        $request->validate([
            'attachment' => 'required|mimes:pdf,doc,docx|max:2048'
        ]);

        // get Project Id
        $response = $this->getTask($task_id)->json('result');
        $project_id = $response['project_id'];

        $studentFileName = Str::random(8) . '_' . $_FILES['attachment']['name'];

        $response = $this->createTaskFile(
            $project_id,
            $task_id,
            $studentFileName,
            base64_encode(file_get_contents($_FILES['attachment']['tmp_name']))
        );

        if ($response) {
            if ($_FILES['attachment']['name'] != '') {
                $file = $request->file('attachment');
                $fileName = $studentFileName;
                $type = $file->getClientMimeType();
                $size = $file->getSize();

                $file->storeAs('uploads/tasks/', $fileName, 'public');

                // $data['client_name'] = $file->getClientOriginalName();
                // $data['file_ext'] = $file->getClientOriginalExtension();
                // $data['file_name'] = $fileName;
                // $data['file_path'] = asset('storage/uploads/tasks/');
                // $data['file_size'] = $file->getSize();
                // $data['file_type'] = $file->getClientMimeType();
                // $data['full_path'] = asset(
                //     'storage/uploads/tasks/' . $fileName
                // );
                // $data['orig_name'] = $file->getClientOriginalName();

                // $data['raw_name'] = $fileName;
                $student_task_file_mapping = new StudentTaskFileMapping();
                $student_task_file_mapping->student_id = auth(
                    'student'
                )->user()->id;
                $student_task_file_mapping->file_name = asset(
                    'storage/uploads/tasks/' . $fileName
                );
                $student_task_file_mapping->save();
            }
        }

        return [
            'message' => 'Attachment upload successful',
            'status' => 'success'
        ];

        // return json_encode([
        //     'data' => json_decode($response)->result,
        //     'status' => 1
        // ]);
    }
}
