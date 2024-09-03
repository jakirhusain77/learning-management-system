<?php

namespace Modules\NPS\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Http\Requests\StoreNPSRequest;
use Modules\NPS\Http\Resources\NPSFormResource;
use Modules\NPS\Http\Resources\NPSFormResource1;
use Modules\NPS\Http\Traits\NPSTrait;

class NPSController extends Controller
{
    use NPSTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        
            $data = $this->NPSFormRepository->allWithSearch(
                ['*'],
                [
                    'student' => function ($query) {
                        // Eager load the enrollments relationship with a condition
                        $query->with(['enrollments' => function ($query) {
                            $query->where('status', 1)
                            // ->groupBy('package_id', 'bootcamp_id', 'course_id')
                            ->with(['batch' => function ($query) {
                                $query->select(['id', 'batch_date']);
                            },
                            'course' => function ($query) {
                                $query->select(['id', 'course_name']);
                            },
                            'package' => function ($query) {
                                $query->select(['id', 'name']);
                            },
                            'bootcamp' => function ($query) {
                                $query->select(['id', 'name']);
                            }
                          ]);
                        }]);
                    },
                    'NPSFormReasonsMappingV2'
                ],
                $rows
            );
            
            $npsCountData = $this->npsData($data);
            return NPSFormResource::collection($data)
            ->additional([
                'meta' => [
                    'total' => $this->NPSFormRepository->allWithSearchTotal(),
                    'range' => $this->calculateRangeForCursor($rows),
                    'nps' => $npsCountData['nps'],
                    'totalStudents' => $npsCountData['totalStudents'],
                    'totalNpsSubmitted' => $npsCountData['totalNpsSubmitted'],
                ]
            ]);
    }

    /**
     * @return AnonymousResourceCollection  
     * This mehtod is used to get NPS Old data
     * */
    public function index1(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return NPSFormResource1::collection(
            $this->NPSFormRepository->allWithSearch1(
                ['*'],
                [
                    'student',
                    'enrollment',
                    'course',
                    'batch',
                    'NPSFormReasonsMapping'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->NPSFormRepository->allWithSearchTotal1(),
                'range' => $this->calculateRangeForCursor1($rows)
            ]
        ]);
    }

     /**
     * @param StoreNPSRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreNPSRequest $request
    ): JsonResponse {

        $count = $this->NPSFormRepository->checkIfDuplicate(
            $request->student_id,
            $request->surveyType,
            $request->courseId,
            $request->batchId 
        );

        if($count > 0){
            $res = array(
                "status" => 1,
                "message" => ""
            );
            return $this->apiResponse(
                $res,
                'NPS Already submitted',
                statusCode: 201
            );
        }
        $npsData =DB::transaction(function () use ($request) {
            if($request->rating > 8){
                $nps = $this->NPSFormRepository->create([
                    'student_id' => $request->student_id,   //needs to be dynamic
                    'enrollment_id' => $request->enrollment_id ,
                    'course_id' => $request->course_id ,
                    'batch_id' => $request->batch_id ,
                    'survey_type' => $request->survey_type,
                    'rating' => $request->rating,
                    'suggestions' => $request->answer,
                    'reason' => 'N'         
                    
                ]);
            } elseif($request->rating > 6) {
                $nps = $this->NPSFormRepository->create([
                    'student_id' => $request->student_id,   //needs to be dynamic
                    'enrollment_id' => $request->enrollment_id ,
                    'course_id' => $request->course_id ,
                    'batch_id' => $request->batch_id ,
                    'survey_type' => $request->survey_type,
                    'rating' => $request->rating,
                    'experience' => $request->answer,
                    'reason' => 'N'         
                    
                ]);
            } else {
                $nps = $this->NPSFormRepository->create([
                    'student_id' => $request->student_id,   //needs to be dynamic
                    'enrollment_id' => $request->enrollment_id ,
                    'course_id' => $request->course_id ,
                    'batch_id' => $request->batch_id ,
                    'survey_type' => $request->survey_type,
                    'rating' => $request->rating,
                    'experience' => $request->answer,
                    'reason' => 'Y'         
                    
                ]);
            }

            foreach($request->reasons as $val){
                    $NPSReasonMaping = $this->NPSFormReasonMapinRepository->create([
                        'nps_id' => $nps->id,
                        'reason_id' => $val
                    ]) ;
            }

            return $nps;
        });

        return $this->apiResponse($npsData,'NPS Submitted successfully',statusCode: 201 );
    }

    // /**
    //  * @return AnonymousResourceCollection
    //  */
    // public function search(): AnonymousResourceCollection
    // {
    //     return NPSFormResource::collection(
    //         $this->NPSFormRepository->NPSFormSearch()
    //     );
    // }
}
