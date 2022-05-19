<?php

namespace Modules\Evaluator\Http\Traits;

use Maatwebsite\Excel\Excel;
use Modules\Evaluator\Exports\EvaluatorExport;

trait EvaluatorTrait
{
    public function export()
    {
        return $this->excel->download(
            new EvaluatorExport($this->EvaluatorRepository),
            'evaluator_csat.csv',
            Excel::CSV
        );
    }

    public function evaluatorsResultsDashboardData()
    {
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
}
