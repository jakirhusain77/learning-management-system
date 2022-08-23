<?php

namespace Modules\Evaluator\Http\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Evaluator\Exports\EvaluatorExport;
use Modules\Evaluator\Jobs\EvaluatorCsvDownload;
use Modules\Evaluator\Jobs\EvaluatorCSVExportStarted;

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
        $filename = 'evaluator-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Evaluator';
        $data['subject1'] = 'Evaluator CSV Export Started';
        $data['subject2'] = 'Evaluator CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/evaluators/{$filename}"
        );

        EvaluatorCSVExportStarted::dispatch($data, auth()->user());

        $this->excel
            ->queue(
                new EvaluatorExport(),
                "exports/tmp/evaluators/{$filename}",
                's3'
            )
            ->chain([new EvaluatorCsvDownload(request()?->user(), $data)]);
        return apiResponse(
            '',
            'Evaluator Csv file exporting started',
            'success'
        );

        // return $this->excel->download(
        //     new EvaluatorExport($this->EvaluatorRepository),
        //     'evaluator_csat.csv',
        //     Excel::CSV
        // );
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
