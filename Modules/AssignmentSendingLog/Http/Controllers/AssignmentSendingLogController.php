<?php

namespace Modules\AssignmentSendingLog\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\AssignmentSendingLog\Http\Resources\AssignmentLogResources;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogMappingRepositoryInterface;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogRepositoryInterface;

class AssignmentSendingLogController extends Controller
{
    private AssignmentLogRepositoryInterface $assignmentLogRepo;
    private AssignmentLogMappingRepositoryInterface $assignmentLogMappingRepo;

    public function __construct(
        AssignmentLogRepositoryInterface $assignmentLogRepo,
        AssignmentLogMappingRepositoryInterface $assignmentLogMappingRepo
    ) {
        $this->assignmentLogRepo = $assignmentLogRepo;
        $this->assignmentLogMappingRepo = $assignmentLogMappingRepo;
    }

    /**
     * Display a listing of the resource.
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return AssignmentLogResources::collection(
            $this->assignmentLogRepo->allWithSearch()
        );
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        return apiResponse([]);
    }
}
