<?php

namespace Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Http\Requests\StoreProjectRequest;
use Modules\ProjectManagement\Http\Resources\ProjectResource;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\ProjectManagement\Jobs\ProjectGroupStudentMappingJob;
use Modules\ProjectManagement\Jobs\TestJob;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectCategoryRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectMentorRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;

class ProjectManagementController extends Controller
{
    use kanboardTrait, DispatchesJobs;

    private ProjectRepositoryInterface $projectRepo;
    private ProjectCategoryRepositoryInterface $projectCategoryRepo;
    private UserRepositoryInterface $userRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private ProjectMentorRepositoryInterface $projectMentorRepo;

    public function __construct(
        ProjectRepositoryInterface $projectRepo,
        ProjectCategoryRepositoryInterface $projectCategoryRepo,
        UserRepositoryInterface $userRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        ProjectMentorRepositoryInterface $projectMentorRepo
    ) {
        $this->projectRepo = $projectRepo;
        $this->projectCategoryRepo = $projectCategoryRepo;
        $this->userRepo = $userRepo;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->projectMentorRepo = $projectMentorRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return ProjectResource::collection($this->projectRepo->allWithSearch());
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
                $request->get('name') . '-User-Group',
                $request->get('course_id') . '-' . $request->get('batch_id')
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

            // Mentors Mapping to kanboard group
            if (
                $request->has('mentors') &&
                count($request->get('mentors')) > 0
            ) {
                $mentors = $this->userRepo->allUsersWithAnArray(
                    $request->get('mentors'),
                    ['id', 'full_name', 'email', 'kanboard_id']
                );

                $mentors->map(function ($mentor) use ($project) {
                    if (is_null($mentor['kanboard_id'])) {
                        $createUserResponse = $this->createUser([
                            'username' => $mentor['email'],
                            'name' => $mentor['full_name'],
                            'email' => $mentor['email'],
                            'password' => 'lsmentoradmin'
                        ]);
                        $this->userRepo->update($mentor->id, [
                            'kanboard_id' => $createUserResponse->json('result')
                        ]);
                    }
                    $this->projectMentorRepo->create([
                        'project_id' => $project->fresh()->id,
                        'mentor_id' => $mentor['id']
                    ]);
                });

                $this->dispatch(
                    new ProjectGroupStudentMappingJob(
                        $request->get('course_id'),
                        $request->get('batch_id'),
                        $createGroupResponse->json('result'),
                        $this->enrollmentRepo
                    )
                );
            }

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
     * @param StoreProjectRequest $request
     * @param $id
     * @return JsonResponse
     * @throws RequestException
     */
    public function update(StoreProjectRequest $request, $id): JsonResponse
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'updateProject',
            'id' => time(),
            'params' => ['project_id' => $id, 'name' => $request->get('name')]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $this->apiResponse(
            [
                'project' => $response->json('result')
            ],
            'Project updated successfully'
        );
    }
}
