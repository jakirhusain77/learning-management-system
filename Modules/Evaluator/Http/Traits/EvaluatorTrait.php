<?php

namespace Modules\Evaluator\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;

trait EvaluatorTrait{
    private EvaluatorRepositoryInterface $EvaluatorRepository;

    public function __construct(
        EvaluatorRepositoryInterface $EvaluatorRepository,
    ) {
        $this->EvaluatorRepository = $EvaluatorRepository;
    }
}