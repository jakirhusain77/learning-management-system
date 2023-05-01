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
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return EvaluatorResource::collection(
            $this->EvaluatorRepository->allWithSearch(
                ['*'],
                ['evaluator_results'],
                $rows
            )
        )->additional([
            'meta' => [
                'total_evaluator' => $this->EvaluatorRepository->total_evaluator(),
                'total_active_evaluator' => $this->EvaluatorRepository->total_active_evaluator(),
                'total_deactive_evaluator' => $this->EvaluatorRepository->total_deactive_evaluator(),
                'total_assignments'=>$this->EvaluatorRepository->total_assignments(),
                'total_backlog_assignments'=>$this->EvaluatorRepository->total_backlog_assignments(),
                'total_pending_assignments'=>$this->EvaluatorRepository->total_pending_assignments(),

                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
}
