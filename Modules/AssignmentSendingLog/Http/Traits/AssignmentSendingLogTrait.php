<?php

namespace Modules\AssignmentSendingLog\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\AssignmentSendingLog\Http\Resources\AssignmentLogMappingListResources;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogMappingRepositoryInterface;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogRepositoryInterface;

trait AssignmentSendingLogTrait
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
     * @param $id
     * @return JsonResponse
     */
    public function getStudentList($id): JsonResponse
    {
        return apiResponse(AssignmentLogMappingListResources::collection($this->assignmentLogMappingRepo->getStudentList($id)));
    }
}
