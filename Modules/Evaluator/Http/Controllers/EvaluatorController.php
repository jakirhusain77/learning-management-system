<?php

namespace Modules\Evaluator\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Evaluator\Http\Resources\EvaluatorResource;
use Modules\Evaluator\Http\Traits\EvaluatorTrait;

class EvaluatorController extends Controller
{
    use EvaluatorTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return EvaluatorResource::collection(
            $this->EvaluatorRepository->allWithSearch()
        );
    }
}
