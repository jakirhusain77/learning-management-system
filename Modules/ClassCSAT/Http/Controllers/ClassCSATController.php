<?php

namespace Modules\ClassCSAT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\ClassCSAT\Http\Requests\StoreClassCSATRequest;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormResource;
use Modules\ClassCSAT\Http\Traits\ClassCSATTrait;

class ClassCSATController extends Controller
{
    use ClassCSATTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return ClassCSATFormResource::collection(
            $this->ClassCSATFormRepository->allWithSearch(
                ['*'],
                [
                    'class_occurance_date.classes.classCourse',
                    'class_occurance_date.classes.classPackage.package',
                    'student',
                    'student.enrollments.edmingleBatch' => function($query)
                    {
                        $query->select(['id','edmingle_batch_name']);
                    }
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->ClassCSATFormRepository->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreClassCSATRequest $request
     * @return JsonResponse
     */
    public function store(StoreClassCSATRequest $request): JsonResponse
    {
        //Checking If CSAT already exists using 'class_date_relation_id'
        /**
         * checking will extend as the class module gets completed
         */
        if (isset($request->class_date_relation_id)) {
            $countEnroll = $this->ClassCSATFormRepository->checkIfDuplicate(
                $request->student_id,
                $request->class_date_relation_id
            );

            // this block will be opened after class table done
            if ($countEnroll) {
                return $this->apiResponse(
                    [],
                    'Already Submitted',
                    statusCode: 200
                );
            }
        }

        $classCSATData = DB::transaction(function () use ($request) {
            $classCSTA = $this->ClassCSATFormRepository->create([
                'student_id' => $request->student_id,
                'class_date_relation_id' => 1,
                'rating' => $request->rating
            ]);

            return $classCSTA;
        });

        return $this->apiResponse(
            $classCSATData,
            'Class CSAT Submitted successfully',
            statusCode: 201
        );
    }

    /**
     * @return JsonResponse
     */
    public function questions(): JsonResponse
    {
        // allData
        $allData = $this->ClassCSATFormReasonRepository->questions();
        if (count($allData) <= 0) {
            return $this->apiResponse([
                'allData' => $allData
            ]);
        }
        return $this->apiResponse([
            'allQuestions' => $allData,
            'parent' => $this->ClassCSATFormReasonRepository->find(
                'id',
                $allData[0]->parent_id,
                [],
                ['id', 'question']
            )
        ]);
    }
}
