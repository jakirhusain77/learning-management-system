<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachResource;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachRepositoryInterface;

class PerformanceCoachController extends Controller
{
    public function __construct(
        protected PerformanceCoachRepositoryInterface $PerformanceCoachRepository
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
            $this->PerformanceCoachRepository->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                // 'total_evaluator' => $this->EvaluatorRepository->total_evaluator(),
                // 'total_active_evaluator' => $this->EvaluatorRepository->total_active_evaluator(),
                // 'total_deactive_evaluator' => $this->EvaluatorRepository->total_deactive_evaluator(),
                // 'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list_details(): 
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachResource::collection(
            $this->PerformanceCoachRepository->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                // 'total_evaluator' => $this->EvaluatorRepository->total_evaluator(),
                // 'total_active_evaluator' => $this->EvaluatorRepository->total_active_evaluator(),
                // 'total_deactive_evaluator' => $this->EvaluatorRepository->total_deactive_evaluator(),
                // 'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
}
