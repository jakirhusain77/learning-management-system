<?php

namespace Modules\Evaluator\Http\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Evaluator\Exports\EvaluatorExport;
use Modules\Evaluator\Jobs\EvaluatorCsvDownload;
use Modules\Evaluator\Notifications\EvaluatorCsvExportStarted;

trait EvaluatorTrait
{
    public function export()
    {
        $filename =
            'evaluator-' . time() . request()?->user()->id . '.csv';

        request()
            ?->user()
            ?->notify(new EvaluatorCsvExportStarted());
        $this->excel
            ->queue(
                new EvaluatorExport($this->EvaluatorRepository),
                "exports/tmp/evaluators/{$filename}",  
                's3'
            )
            ->chain([
                new EvaluatorCsvDownload(
                    request()?->user(),
                    Storage::disk('s3')->url("exports/tmp/evaluators/{$filename}")
                )
            ]);
        return apiResponse('', 'Evaluator Csv file exporting started', 'success');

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
