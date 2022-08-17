<?php

namespace Modules\AssignmentSendingLog\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
     * @return AnonymousResourceCollection
     */
    public function getStudentList($id): AnonymousResourceCollection
    {
        return AssignmentLogMappingListResources::collection($this->assignmentLogMappingRepo->getStudentList(
            $id,
            ['*'],
            [],
            request()?->has('rows') ? request('rows') : 15
        ))->additional([
            'meta' => [
                'total' => $this->assignmentLogMappingRepo->getStudentListTotal($id)
            ]
        ]);
    }
}
