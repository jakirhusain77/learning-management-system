<?php

namespace Modules\EvaluatorCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

trait EvaluatorCSATTrait{
    private EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository;
    private EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository;

    public function __construct(
        EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository,
        EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository
    ) {
        $this->EvaluatorCSATFormRepository = $EvaluatorCSATFormRepository;
        $this->EvaluatorCSATFormReasonRepository = $EvaluatorCSATFormReasonRepository;
    }

}