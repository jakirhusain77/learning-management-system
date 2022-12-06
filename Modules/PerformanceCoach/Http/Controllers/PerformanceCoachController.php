<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachResource;
use Illuminate\Http\JsonResponse;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Http\Requests\PCAllocationRequest;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachAllocationResource;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachMasterResource;
use Modules\PerformanceCoach\Http\Traits\PCMasterTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\CoachRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachRepositoryInterface;

class PerformanceCoachController extends Controller
{
    use PCMasterTrait;
    
    public function __construct(
        protected PerformanceCoachRepositoryInterface $performanceCoachRepository,
        protected CoachRepositoryInterface $coachRepository
    ) {
    }
    
    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachResource::collection(
            $this->coachRepository->allWithSearch(
                ['*'],
                [],
                $rows
            )
        );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list_details(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachMasterResource::collection(
            $this->coachRepository->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'totalData' => $this->coachRepository->allWithSearchWithOutPaginationCount(),
                // 'total_evaluator' => $this->EvaluatorRepository->total_evaluator(),
                // 'total_active_evaluator' => $this->EvaluatorRepository->total_active_evaluator(),
                // 'total_deactive_evaluator' => $this->EvaluatorRepository->total_deactive_evaluator(),
                'range' => $this->calculateRangeForCursors($rows)
            ]
        ]);
    }

    public function index()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return PerformanceCoachAllocationResource::collection(
            $this->performanceCoachRepository->allWithSearch(
                relations: [
                    'enrollments.batchAssigner',
                    'enrollments.course',
                    'enrollments.batch',
                    'enrollments.package',
                    'performanceCoach.user'
                ],
                count: request()?->has('rows') ? request('rows') : 15
            )
        )->additional([
            'meta' => [
                'total' => $this->performanceCoachRepository->allWithSearchTotal(),
                'allocatedPc' => $this->performanceCoachRepository->allWithSearchTotalPcAssigned(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->performanceCoachRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->performanceCoachRepository->allWithSearchCountWithPreviousPageCursor(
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
