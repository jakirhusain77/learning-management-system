<?php

namespace Modules\EvaluatorCSAT\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Controller;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormResource;
use Modules\EvaluatorCSAT\Http\Traits\EvaluatorCSATTrait;
use Modules\EvaluatorCSAT\Http\Requests\StoreEvaluatorCSATRequest;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormReasonResource;

class EvaluatorCSATController extends Controller
{
    use EvaluatorCSATTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return EvaluatorCSATFormResource::collection(
            $this->EvaluatorCSATFormRepository->allWithSearch()
        );
    }
}
