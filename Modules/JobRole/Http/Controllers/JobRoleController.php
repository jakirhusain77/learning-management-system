<?php

namespace Modules\JobRole\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\JobRole\Repositories\Interfaces\JobRoleRepositoryInterface;

class JobRoleController extends Controller
{
    private JobRoleRepositoryInterface $jobRoleRepo;

    public function __construct(JobRoleRepositoryInterface $jobRoleRepo)
    {
        $this->jobRoleRepo = $jobRoleRepo;
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->jobRoleRepo->searchJobRoles());
    }

    /**
     * @return JsonResponse
     */
    public function searchJobRolesWithArray(): JsonResponse
    {
        return apiResponse($this->jobRoleRepo->searchJobRolesWithArray());
    }
}
