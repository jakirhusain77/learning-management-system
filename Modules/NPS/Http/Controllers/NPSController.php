<?php

namespace Modules\NPS\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\NPS\Http\Requests\StoreNPSRequest;
use Modules\NPS\Http\Resources\NPSFormResource;
use Modules\NPS\Http\Traits\NPSTrait;

class NPSController extends Controller
{
    use NPSTrait;



     /**
     * @param StoreNPSRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreNPSRequest $request
    ): JsonResponse {
        // $request->request->add(['created_by' => auth()->user()->id]);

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
                'NPS Submitted successfully',
                statusCode: 201
            );
        }
        if($request->rating > 8){
            $nps = $this->NPSFormRepository->create([
                'student_id' => $request->student_id,   //needs to be dynamic
                'enrollment_id' => $request->enrollId ,
                'course_id' => $request->courseId ,
                'batch_id' => $request->batchId ,
                'survey_type' => $request->surveyType,
                'rating' => $request->rating,
                'suggestions' => $request->answer,
                'reason' => 'N'         
                
            ]);
        } elseif($request->rating > 6) {
            $nps = $this->NPSFormRepository->create([
                'student_id' => $request->student_id,   //needs to be dynamic
                'enrollment_id' => $request->enrollId ,
                'course_id' => $request->courseId ,
                'batch_id' => $request->batchId ,
                'survey_type' => $request->surveyType,
                'rating' => $request->rating,
                'experience' => $request->answer,
                'reason' => 'N'         
                
            ]);
        } else {
            $nps = $this->NPSFormRepository->create([
                'student_id' => $request->student_id,   //needs to be dynamic
                'enrollment_id' => $request->enrollId ,
                'course_id' => $request->courseId ,
                'batch_id' => $request->batchId ,
                'survey_type' => $request->surveyType,
                'rating' => $request->rating,
                'experience' => $request->answer,
                'reason' => 'Y'         
                
            ]);
        }
        $reasons = explode(',',$request->reason);

        // foreach($reasons as $val){
        //         $NPSReasonMaping = $this->NPSFormReasonMapinRepository->create([
        //             'nps_id' => $nps->id,
        //             'reasons_id' => $val
        //         ]) ;
        // }

        return $this->apiResponse(
            $nps,
            'NPS Submitted successfully',
            statusCode: 201
        );
    }
}
