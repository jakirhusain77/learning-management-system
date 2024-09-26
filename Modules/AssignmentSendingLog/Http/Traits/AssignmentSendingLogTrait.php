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
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return AssignmentLogMappingListResources::collection($this->assignmentLogMappingRepo->getStudentList(
            $id,
            ['*'],
            [],
            $rows
        ))->additional([
            'meta' => [
                'total' => $this->assignmentLogMappingRepo->getStudentListTotal($id),
                'range' => $this->calculateRangeForCursorStudent($id, $rows)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursorStudent($assingment_log_id, $rows): array
    {
        $totalRecordsCount = $this->assignmentLogMappingRepo->allWithSearchWithOutPaginationCount($assingment_log_id);

        $response = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            
            $totalAfterCursor = $this->assignmentLogMappingRepo->allWithSearchCountWithPreviousPageCursor(
                $assingment_log_id,
                $cursor->id,
                ['*']
            );
            $response = [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->assignmentLogMappingRepo->allWithSearchCountWithNextPageCursor(
                    $assingment_log_id,
                    $cursor->id,
                    ['*']
                );
                $response = [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
        }
        
        return $response;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->assignmentLogRepo->allWithSearchWithOutPaginationCount();

        $response = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            $totalAfterCursor = $this->assignmentLogRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            $response = [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->assignmentLogRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $response = [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
        }
        return $response;
    }
}
