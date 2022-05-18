<?php

namespace Modules\StudentTasks\Http\Controllers;

use Arr;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTaskTrait;

class StudentTasksController extends Controller
{
    use kanboardTrait, ProjectTaskTrait;

    private EnrollmentRepositoryInterface $enrollRepo;

    public function __construct(EnrollmentRepositoryInterface $enrollRepo)
    {
        $this->enrollRepo = $enrollRepo;
    }

    public function index()
    {
        $enrollments = Enrollment::query()
            ->where('student_id', auth()->user()->id)
            ->get(['course_id', 'batch_id'])
            ->toArray();
        $data = [];
        foreach ($enrollments as $key => $enrollment) {
            $project = Project::where('course_id', $enrollment['course_id'])
                ->where('batch_id', $enrollment['batch_id'])
                ->first();
            if ($project) {

                $data[$key]['tasks'] = $this->getAllTasks(
                    $project->kan_project_id,
                    'assignee:' . auth()->user()->kanboard_id
                )->json();

                $data[$key]['columns'] = $this->getColumns(
                    $project->kan_project_id,
                    'assignee:' . auth()->user()->kanboard_id
                )->json();

                $data[$key]['projectDetails'] = [
                    'name' => $project['name'],
                    'kan_group_id' => $project['kan_group_id'],
                    'kan_project_id' => $project['kan_project_id']
                ];
            }
        }

        return $data;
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
}
