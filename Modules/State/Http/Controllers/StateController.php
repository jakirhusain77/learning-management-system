<?php

namespace Modules\State\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\State\Http\Resources\StateResource;
use Modules\State\Repositories\Interfaces\StateRepositoryInterface;

class StateController extends Controller
{
    private StateRepositoryInterface $stateRepo;

    public function __construct(StateRepositoryInterface $stateRepo)
    {
       $this->stateRepo = $stateRepo; 
    }

   /**
     * @return JsonResponse
     */
    public function index():JsonResponse
    {
        return $this->apiResponse($this->stateRepo->getAllState());
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return StateResource::collection(
            $this->stateRepo->searchStates()
        )->additional([
            'meta' => [
                'total' => $this->stateRepo->searchStatesCount(),
            ]
        ]);
    }

    
}
