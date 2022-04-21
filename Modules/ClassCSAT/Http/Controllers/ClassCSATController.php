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

        //Checking If CSAT already exists using 'class_date_relation_id'
        if(isset($request->class_date_relation_id)){
            $countEnroll = $this->ClassCSATFormRepository->checkIfDuplicate(
                $request->student_id,
                $request->class_date_relation_id,
            );

            // this block will be opened after class table done
            // if($countEnroll){
            //     return $this->apiResponse([],'Already Submitted',statusCode: 200);
            // }
        }


        $classCSATData =DB::transaction(function () use ($request) {
            $classCSTA = $this->ClassCSATFormRepository->create([
                'student_id' => $request->student_id,
                'class_date_relation_id' => 1,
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
