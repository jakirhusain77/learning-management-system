<?php

namespace Modules\ClassCSAT\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Controller;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormResource;
use Modules\ClassCSAT\Repositories\Classes\ClassCSATFormRepository;

class ClassCSATController extends Controller
{
    private ClassCSATFormRepository $classCsatFormRepo;

    public function __construct(
        ClassCSATFormRepository $classCsatFormRepo
    ) {
        $this->classCsatFormRepo = $classCsatFormRepo;
    }

     /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return ClassCSATFormResource::collection(
            $this->classCsatFormRepo->allWithSearch()
        );
    }
}
