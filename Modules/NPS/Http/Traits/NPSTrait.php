<?php

namespace Modules\NPS\Http\Traits;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\NPS\Http\Resources\NPSFormReasonResource;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;

trait NPSTrait
{
    private NPSFormReasonRepositoryInterface $NPSFormReasonReposirory;

    public function __construct(
        NPSFormReasonRepositoryInterface $NPSFormReasonReposirory
    ) {
       $this->NPSFormReasonReposirory = $NPSFormReasonReposirory;
    }

     /**
     * Display a listing of the resource.
     * @return AnonymousResourceCollection
     */
    public function getNPSFormReason(): AnonymousResourceCollection
    {
        return NPSFormReasonResource::collection($this->NPSFormReasonReposirory->allWithOutPagination());
    }
    
    
}
