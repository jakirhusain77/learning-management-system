<?php

namespace Modules\Evaluator\Http\Traits;

use Illuminate\Support\Facades\Cache;
use Modules\Evaluator\Jobs\EvaluatorCSVDownloadExport;

trait EvaluatorTrait
{
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->EvaluatorRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->EvaluatorRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->EvaluatorRepository->allWithSearchCountWithPreviousPageCursor(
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

    public function export()
    {
        $request = request();

        EvaluatorCSVDownloadExport::dispatch($request?->user(), $request?->all())->onQueue('default_medium');

        return apiResponse('', 'Evaluator Csv file exporting started', 'success');
    }

    public function evaluatorsResultsDashboardData()
    {
        return Cache::remember(
            'dashboard.evaluator_results.data',
            60 * 30,
            function () {
                return apiResponse([
                    'pie' => [
                        ['Section', 'Number'],
                        [
                            'Backlog',
                            $this->resultRepo->totalResultsWhereStatusIsBacklog()
                        ],
                        [
                            'Pending',
                            $this->resultRepo->totalResultsWhereStatusIsPending()
                        ],
                        [
                            'Evaluated',
                            $this->resultRepo->totalResultsWhereStatusIsEvaluated()
                        ]
                    ],
                    'evaluators' => $this->EvaluatorRepository->topEvaluatorsWithMostResultsInBacklog()
                ]);
            }
        );
    }
}
