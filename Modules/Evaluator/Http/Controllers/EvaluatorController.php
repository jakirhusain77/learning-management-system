<?php

namespace Modules\Evaluator\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Maatwebsite\Excel\Excel;
use Modules\Evaluator\Http\Resources\EvaluatorResource;
use Modules\Evaluator\Http\Traits\EvaluatorTrait;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

class EvaluatorController extends Controller
{
    use EvaluatorTrait;

    public function __construct(
        protected EvaluatorRepositoryInterface $EvaluatorRepository,
        protected ResultRepositoryInterface $resultRepo,
        protected Excel $excel
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return EvaluatorResource::collection(
            $this->EvaluatorRepository->allWithSearch()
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
                ],
                ['Total', $this->resultRepo->totalResults()]
            ],
            'evaluators' => $this->EvaluatorRepository->topEvaluatorsWithMostResultsInBacklog()
        ]);
    }
}
