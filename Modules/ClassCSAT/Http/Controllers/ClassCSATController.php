<?php

namespace Modules\ClassCSAT\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Controller;
use DB;
use Illuminate\Http\JsonResponse;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormResource;
use Modules\ClassCSAT\Http\Traits\ClassCSATTrait;
use Modules\ClassCSAT\Http\Requests\StoreClassCSATRequest;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormReasonResource;

class ClassCSATController extends Controller
{
    use ClassCSATTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return ClassCSATFormResource::collection(
            $this->ClassCSATFormRepository->allWithSearch()
        );
    }

    /**
     * @param StoreClassCSATRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreClassCSATRequest $request
    ): JsonResponse {

        $classCSATData =DB::transaction(function () use ($request) {
            $classCSTA = $this->ClassCSATFormRepository->create([
                'student_id' => $request->student_id,   //needs to be dynamic
                'rating' => $request->rating   
            ]);

            return $classCSTA;
        });

        return $this->apiResponse($classCSATData,'Class CSAT Submitted successfully',statusCode: 201 );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function questions(): AnonymousResourceCollection
    {
        return ClassCSATFormReasonResource::collection(
            $this->ClassCSATFormReasonRepository->questions()
        );
    }
}
