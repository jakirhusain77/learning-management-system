<?php

namespace Modules\NPS\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\NPS\Http\Resources\NPSFormResource;
use Modules\NPS\Http\Traits\NPSTrait;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSFormController extends Controller
{
    use NPSTrait;
    
    private NPSFormRepositoryInterface $npsFormRepo;

    public function __construct(NPSFormRepositoryInterface $npsFormRepo)
    {
        $this->npsFormRepo = $npsFormRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index() : AnonymousResourceCollection
    {
        return NPSFormResource::collection(
            $this->npsFormRepo->getList()
        );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return NPSFormResource::collection(
            $this->npsFormRepo->NPSFormSearch()
        );
    }
}
