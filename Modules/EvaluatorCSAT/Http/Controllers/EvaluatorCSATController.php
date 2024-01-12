<?php

namespace Modules\EvaluatorCSAT\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Http\Requests\StoreEvaluatorCSATRequest;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormResource;
use Modules\EvaluatorCSAT\Http\Traits\EvaluatorCSATTrait;

class EvaluatorCSATController extends Controller
{
    use EvaluatorCSATTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return EvaluatorCSATFormResource::collection(
            $this->EvaluatorCSATFormRepository->allWithSearch(
                ['*'],
                [
                    'result.student_assignment.enrollment.batch',
                    'result.student_assignment.enrollment.course',
                    'result.student_assignment.enrollment.package',
                    'result.student_assignment.enrollment.edmingleBatch' => function($query) {
                        $query->select(['id', 'edmingle_batch_name']);
                    },
                    'student',
                    'evaluator'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->EvaluatorCSATFormRepository->allWithSearchTotal(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param StoreAssignmentCSATRequest $request
     * @return JsonResponse
     */
    public function store(StoreEvaluatorCSATRequest $request): JsonResponse
    {
        //Checking If CSAT already exists using 'result_id'
        if (isset($request->result_id)) {
            $countEnroll = $this->EvaluatorCSATFormRepository->checkIfDuplicate(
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
            $csat = $this->EvaluatorCSATFormRepository->create([
                'student_id' => $request->student_id, //needs to be dynamic
                'result_id' => $request->result_id,
                'evaluator_id' => $request->evaluator_id,
                'rating' => $request->rating,
                'status' => EvaluatorCSATForm::STATUS_TYPE_1,
                'other_option' => $request->other ?? null,
                'comment' => $request->details
            ]);

            foreach ($request->reason as $val) {
                $this->EvaluatorCSATFormReasonMapingRepository->create([
                    'csat_id' => $csat->id,
                    'reason_id' => $val
                ]);
            }

            return $csat;
        });
        return $this->apiResponse(
            $csatData,
            'Evaluator CSAT Submitted Successfully',
            statusCode: 201
        );
    }
}
