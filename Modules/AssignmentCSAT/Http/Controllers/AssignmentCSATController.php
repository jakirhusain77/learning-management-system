<?php

namespace Modules\AssignmentCSAT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\AssignmentCSAT\Http\Requests\StoreAssignmentCSATRequest;
use Modules\AssignmentCSAT\Http\Resources\AssignmentCSATFormResources;
use Modules\AssignmentCSAT\Http\Traits\AssignmentCSATTrait;

class AssignmentCSATController extends Controller
{
    use AssignmentCSATTrait;

    /**
     * Display a listing of the resource.
     * @return AnonymousResourceCollection
     */
    public function index():AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return AssignmentCSATFormResources::collection(
            $this->assignmentCSATFormRepo->allWithSearch(
                columns: ['*'],
                relations: ['enrollment.edmingleBatch' => function ($query) {
                    $query->select(['id', 'edmingle_batch_name']);
                }],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->assignmentCSATFormRepo->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }


     /**
     * @param StoreAssignmentCSATRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreAssignmentCSATRequest $request
    ): JsonResponse {
        //Checking If CSAT already exists using 'enrollment_id'
        if(isset($request->enrollment_id)){
            $countEnroll = $this->assignmentCSATFormRepo->checkIfDuplicate(
                $request->student_id,
                $request->assignment_id,
                $request->enrollment_id
            );

            if($countEnroll){
                return $this->apiResponse([],'Already Submitted',statusCode: 200);
            }
        }

        //Checking If CSAT already exists using 'package_id'
        if(isset($request->package_id)){
            $countPackage = $this->assignmentCSATFormRepo->checkIfDuplicate(
                $request->student_id,
                $request->assignment_id,null,
                $request->package_id
            );

            if($countPackage){
                return $this->apiResponse([],'Already Submitted',statusCode: 200);
            }
        }
        //Store data in assignment_csat_form Table
        $csatData =DB::transaction(function () use ($request) {
                $csat = $this->assignmentCSATFormRepo->create([
                    'student_id' => $request->student_id,   //needs to be dynamic
                    'enrollment_id' => $request->enrollment_id ?? null ,
                    'assignment_id' => $request->assignment_id ,
                    'package_id' => $request->package_id ?? null ,
                    'course_id' => $request->course_id ,
                    'batch_id' => $request->batch_id ,
                    'rating' => $request->rating,
                    'comment' => $request->desc ?? null

                ]);

            foreach($request->selectedOrderIds as $val){
                $this->assignmentCSATFormReasonsMappingRepo->create([
                        'csat_id' => $csat->id,
                        'reason_id' => $val
                    ]) ;
            }

            return $csat;
        });
        return $this->apiResponse($csatData,'Assignment CSAT Submitted Successfully',statusCode: 201);

    }

}
