<?php

namespace Modules\Evaluator\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Evaluator\Exports\EvaluatorExport;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Evaluator\Http\Resources\EvaluatorResource;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;

trait EvaluatorTrait{
    private EvaluatorRepositoryInterface $EvaluatorRepository;
    private Excel $excel;

    public function __construct(
        EvaluatorRepositoryInterface $EvaluatorRepository,
        Excel $excel
    ) {
        $this->EvaluatorRepository = $EvaluatorRepository;
        $this->excel = $excel;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search_filter(): AnonymousResourceCollection
    {
        return EvaluatorResource::collection(
            $this->EvaluatorRepository->allWithSearch()
        );
    }

    public function export()
    {
        
        return $this->excel->download(
            new EvaluatorExport($this->EvaluatorRepository),
            "evaluator_csat.csv",
            Excel::CSV
        );
    }
}