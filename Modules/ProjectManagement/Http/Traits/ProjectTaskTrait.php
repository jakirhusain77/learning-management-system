<?php

namespace Modules\ProjectManagement\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Modules\Enrollment\Entities\Enrollment;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreCourseCompletionTaskRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskCommentRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskCommentStudentRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\StoreTaskFileRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateTaskColumnRequest;
use Modules\ProjectManagement\Http\Requests\Tasks\UpdateTaskColumnFrontendRequest;
use Modules\ProjectManagement\Jobs\StudentTaskCreationJob;
use Modules\ProjectManagement\Jobs\Tasks\SendEmailsToMentorsOnTaskCommentAdded;
use Modules\ProjectManagement\Jobs\Tasks\SendEmailsToStudentsOnTaskCommentAdded;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
     * @param UpdateTaskColumnRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     * @throws RequestException
     */
    public function changeTaskColumnFromFrontend(
        UpdateTaskColumnFrontendRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        $this->moveTaskPosition(
            $taskId,
            $project->kan_project_id,
            $request->get('columnId')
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
     */
    public function storeComment(
        StoreTaskCommentRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        try {
            $task = $this->getTask($taskId)->json('result');
        } catch (RequestException $e) {
            return apiResponse('', 'kanboard getTask api is giving error', 500);
        }
        try {
            $this->createComment(
                $taskId,
                auth()->user()->kanboard_id,
                $request->get('content')
            );
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard createComment api is giving error',
                500
            );
        }

        $this->sendEmailsToMentorsAndStudentsOnTaskCommentAddition(
            $project,
            $task
        );
        return apiResponse('', 'Comment created successfully');
    }

    /**
     * @param StoreTaskCommentRequest $request
     * @param Project $project
     * @param $taskId
     * @return JsonResponse
     */
    public function storeCommentStudent(
        StoreTaskCommentStudentRequest $request,
        Project $project,
        $taskId
    ): JsonResponse {
        try {
            $task = $this->getTask($taskId)->json('result');
        } catch (RequestException $e) {
            return apiResponse('', 'kanboard getTask api is giving error', 500);
        }
        try {
            $this->createComment(
                $taskId,
                auth()->user()->kanboard_id,
                $request->get('comment')
            );
        } catch (RequestException $e) {
            return apiResponse(
                '',
                'kanboard createComment api is giving error',
                500
            );
        }

        $this->sendEmailsToMentorsAndStudentsOnTaskCommentAddition(
            $project,
            $task
        );
        return apiResponse('', 'Comment created successfully');
    }

    /**
     * @param Project $project
     * @param $task
     * @return void
     */
    private function sendEmailsToMentorsAndStudentsOnTaskCommentAddition(
        Project $project,
        $task
    ): void {
        SendEmailsToMentorsOnTaskCommentAdded::dispatchIf(
            $project->mentors()->count() > 0,
            $project,
            $task
        );

        SendEmailsToStudentsOnTaskCommentAdded::dispatch($project, $task);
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
            'file_name' =>
                time() .
                '_' .
                uniqid('task_file', false) .
                '.' .
                $request->file('file')?->getClientOriginalExtension()
        ]);

        return apiResponse('', 'Task file added successfully');
    }

    /**
     * @param $fileId
     * @return JsonResponse|BinaryFileResponse
     */
    public function downloadTaskFiles($fileId): BinaryFileResponse|JsonResponse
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

    /**
     * @param StoreCourseCompletionTaskRequest $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function storeCourseCompletionTask(
        StoreCourseCompletionTaskRequest $request,
        Enrollment $enrollment
    ): JsonResponse {
        $project = $this->projectRepository->projectWithSpecificCourseAndBatch(
            $enrollment->course_id,
            $enrollment->batch_id
        );
        if ($project === null) {
            return apiResponse('', 'Project dose not exists', 'error', 404);
        }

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

        $request['student_ids'] = [$enrollment->student->kanboard_id];

        $request->request->add([
            'creator_id' => auth()->user()->kanboard_id,
            'project_id' => $project->kan_project_id
        ]);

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
}
