<?php

namespace Modules\JobRole\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\JobRole\Http\Resources\SearchJobRoleResource;
use Modules\JobRole\Repositories\Interfaces\JobRoleRepositoryInterface;

class JobRoleController extends Controller
{
    private JobRoleRepositoryInterface $jobRoleRepo;

    public function __construct(JobRoleRepositoryInterface $jobRoleRepo)
    {
        $this->jobRoleRepo = $jobRoleRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchJobRoleResource::collection(
            $this->jobRoleRepo->searchJobRoles()
        )->additional([
            'meta' => [
                'total' => $this->jobRoleRepo->searchJobRoleCount(),
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchJobRolesWithArray(): JsonResponse
    {
        return apiResponse($this->jobRoleRepo->searchJobRolesWithArray());
    }
}
