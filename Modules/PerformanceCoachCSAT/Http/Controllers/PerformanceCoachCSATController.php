<?php

namespace Modules\PerformanceCoachCSAT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;
use Modules\PerformanceCoachCSAT\Http\Requests\StorePerformanceCoachCSATRequest;
use Modules\PerformanceCoachCSAT\Http\Resources\PerformanceCoachCSATFormResource;
use Modules\PerformanceCoachCSAT\Http\Traits\PerformanceCoachCSATTrait;

class PerformanceCoachCSATController extends Controller
{
    use PerformanceCoachCSATTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachCSATFormResource::collection(
            $this->PerformanceCoachCSATFormRepository->allWithSearch(
                ['*'],
                [
                    'result.student_assignment.enrollment.batch',
                    'result.student_assignment.enrollment.course',
                    'result.student_assignment.enrollment.package',
                    'student',
                    'evaluator'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->PerformanceCoachCSATFormRepository->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StorePerformanceCoachCSATRequest $request
     * @return JsonResponse
     * @throws \Throwable
     */
    public function store(
        StorePerformanceCoachCSATRequest $request
    ): JsonResponse {
        //Checking If CSAT already exists using 'result_id'
        if (isset($request->result_id)) {
            $countEnroll = $this->PerformanceCoachCSATFormRepository->checkIfDuplicate(
                $request->student_id,
                $request->result_id
            );

            if ($countEnroll) {
                return $this->apiResponse(
                    null,
                    'Already Submitted',
                    statusCode: 200
                );
            }
        }
        //Store data in evaluator_csat_form Table
        $csatData = DB::transaction(function () use ($request) {
            $csat = $this->PerformanceCoachCSATFormRepository->create([
                'student_id' => $request->student_id, //needs to be dynamic
                'result_id' => $request->result_id,
                'evaluator_id' => $request->evaluator_id,
                'rating' => $request->rating,
                'status' => PerformanceCoachCSATForm::STATUS_TYPE_1,
                'other_option' => $request->other ?? null,
                'comment' => $request->details
            ]);

            foreach ($request->reason as $val) {
                $this->PerformanceCoachCSATFormReasonMapingRepository->create([
                    'csat_id' => $csat->id,
                    'reason_id' => $val
                ]);
            }

            return $csat;
        });
        return $this->apiResponse(
            $csatData,
            'PerformanceCoach CSAT Submitted Successfully',
            statusCode: 201
        );
    }
}
