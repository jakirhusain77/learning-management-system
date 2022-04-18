<?php

namespace Modules\State\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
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
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse( $this->stateRepo->searchStates());
    }

    
}
