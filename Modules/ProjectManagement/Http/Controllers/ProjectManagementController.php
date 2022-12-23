<?php

namespace Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\StoreProjectRequest;
use Modules\ProjectManagement\Http\Requests\UpdateProjectRequest;
use Modules\ProjectManagement\Http\Resources\ProjectResource;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Http\Traits\ProjectTrait;
use Modules\ProjectManagement\Jobs\ProjectGroupStudentMappingJob;
use Modules\ProjectManagement\Jobs\SendEmailsToMentorsOnProjectUpdate;
use Modules\ProjectManagement\Jobs\SendEmailsToStudentsOnProjectUpdate;
use Modules\ProjectManagement\Notifications\ProjectCreate;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectCategoryRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectMentorRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;

class ProjectManagementController extends Controller
{
    use kanboardTrait, DispatchesJobs, ProjectTrait;

    public function __construct(
        private ProjectRepositoryInterface $projectRepo,
        private ProjectCategoryRepositoryInterface $projectCategoryRepo,
        private UserRepositoryInterface $userRepo,
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private ProjectMentorRepositoryInterface $projectMentorRepo
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return ProjectResource::collection(
            $this->projectRepo->allWithFilters(
                ['*'],
                [
                    'course',
                    'batch',
                    'mentors',
                    'mentors.user',
                    'creator',
                    'updater'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->projectRepo->allWithFiltersTotal(),
                'total_project' => $this->projectRepo->total_project(),
                'total_associated_mentor' => $this->projectRepo->total_associated_mentor(),
                'total_associated_enrollments' => $this->projectRepo->total_associated_enrollments(
                    [
                        'enrollments' => fn($q) => $q->select([
                            'id',
                            'course_id',
                            'batch_id'
                        ])
                    ]
                ),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreProjectRequest $request
     * @return JsonResponse
     * @throws RequestException
     * @throws Throwable
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        if (
            $this->projectRepo->projectWithSpecificCourseAndBatch(
                $request->get('course_id'),
                $request->get('batch_id')
            )
        ) {
            return apiResponse(
                '',
                'Project already exists for this course and batch',
                'error',
                422
            );
        }

        $project = DB::transaction(function () use ($request) {
            // Creating the Kanboard Project
            $createProjectResponse = $this->createProject(
                $request->get('name')
            );

            // Get all active project categories
            $categories = $this->projectCategoryRepo->allActive(['id', 'name']);

            // creating the kanboard category
            $categories->map(function ($category) use ($createProjectResponse) {
                $this->createCategory(
                    $category['name'],
                    $createProjectResponse->json('result')
                );
            });

            // Creating the Kanboard Project
            $createGroupResponse = $this->createGroup(
                $request->get('name') .
                    '-User-Group-' .
                    uniqid('kanboardGroup', false),
                $request->get('course_id') . '-' . $request->get('batch_id')
            );

            $this->changeBacklogColumnPositionToFirst(
                $createProjectResponse->json('result')
            );

            // adding the Kanboard Project to Group
            $addProjectGroupResponse = $this->addProjectGroup(
                $createProjectResponse->json('result'),
                $createGroupResponse->json('result')
            );

            // Storing the Kanboard Project
            $project = $this->projectRepo->create([
                'name' => $request->get('name'),
                'course_id' => $request->get('course_id'),
                'batch_id' => $request->get('batch_id'),
                'kan_project_id' => $createProjectResponse->json('result'),
                'kan_group_id' => $createGroupResponse->json('result'),
                'created_by' => auth()->user()->id
            ]);

            // Mentors Mapping
            $this->projectMentorsMapping($request, $project);

            ProjectGroupStudentMappingJob::dispatch(
                $request->get('course_id'),
                $request->get('batch_id'),
                $project->fresh(),
                $createGroupResponse->json('result'),
                $this->enrollmentRepo
            );

            // CREATE NOTIFICATION
            auth()
                ->user()
                ?->notify(new ProjectCreate(auth()->user(), $project['name']));

            return $project;
        });

        return $this->apiResponse(
            [
                'project' => ProjectResource::make($project->fresh())
            ],
            'Project Created Successfully',
            201
        );
    }

    /**
     * @param UpdateProjectRequest $request
     * @param Project $project
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateProjectRequest $request,
        Project $project
    ): JsonResponse {
        DB::transaction(function () use ($project, $request) {
            $this->updateProject(
                $request->get('name'),
                $project->kan_project_id
            );

            $project->update(['name' => $request->get('name')]);

            if (
                $request->has('mentors') &&
                count($request->get('mentors')) > 0
            ) {
                $this->projectMentorRepo->deleteAllRecordsWithSpecificProjectID(
                    $project->id
                );
                $this->projectMentorsMapping($request, $project);
            }

            if (
                $request->has('mentors') &&
                count($request->get('mentors')) === 0
            ) {
                $this->projectMentorRepo->deleteAllRecordsWithSpecificProjectID(
                    $project->id
                );
            }

            $this->sendEmailsToMentorsAndStudents($project);
        });

        return $this->apiResponse(
            [
                'project' => ProjectResource::make($project->fresh())
            ],
            'Project updated successfully'
        );
    }

    /**
     * @param Project $project
     * @return void
     */
    private function sendEmailsToMentorsAndStudents(Project $project): void
    {
        SendEmailsToMentorsOnProjectUpdate::dispatchIf(
            $project->mentors()->count() > 0,
            $project
        );
        SendEmailsToStudentsOnProjectUpdate::dispatch($project);
    }

    /**
     * @param mixed $projectId
     * @return void
     * @throws RequestException
     */
    public function changeBacklogColumnPositionToFirst(mixed $projectId): void
    {
        $columns = collect($this->getColumns($projectId)->json('result'));

        $column = $columns
            ->filter(function ($item) {
                return $item['title'] === 'Backlog';
            })
            ->first();

        $this->changeColumnPosition($projectId, $column['id'], 1);

        $column = $columns
            ->filter(function ($item) {
                return $item['title'] === 'In review';
            })
            ->first();

        // check if column exists
        if ($column) {
            $this->removeColumn($column['id']);
        }
    }
}
