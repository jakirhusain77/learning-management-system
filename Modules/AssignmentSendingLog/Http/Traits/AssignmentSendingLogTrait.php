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

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->assignmentLogRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->assignmentLogRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->assignmentLogRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }
}
