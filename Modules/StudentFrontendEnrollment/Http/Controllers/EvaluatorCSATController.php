<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentEvaluatorCSATRequest;
use Throwable;

class EvaluatorCSATController extends Controller
{
    /**
     * @param Result $result
     * @return JsonResponse
     */
    public function evaluatorCSATFormReason(Result $result): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'topic' => $result->load(['student_assignment.assignment.topic'])
                ->student_assignment->assignment->topic->title,
            'lowRateOptions' => [
                'question' =>
                    "Please help us understand why the evaluator's feedback is not satisfoctory",
                'options' => EvaluatorCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "Please help us understand why the evaluator's feedback is not satisfoctory"
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'midRateOptions' => [
                'question' =>
                    'Please let us know how we can make your experience better. ',
                'options' => EvaluatorCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        'Please let us know how we can make your experience better. '
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'highRateOptions' => [
                'question' =>
                    "Please help us understand what was valuable about the evaluator's feedback on your last assignment",
                'options' => EvaluatorCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "Please help us understand what was valuable about the evaluator's feedback on your last assignment"
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ]
        ]);
    }

    /**
     * @throws Throwable
     */
    public function submit(
        SubmitStudentEvaluatorCSATRequest $request,
        Result $result
    ): JsonResponse {
        if ($result->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        if ($result->evaluatorcsatform()->count() >= 1) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Evaluator CSAT already submitted',
                    'data' => null
                ],
                422
            );
        }

        DB::transaction(static function () use ($request, $result) {
            $cast = $result->evaluatorcsatform()->create([
                'student_id' => $result->student_id,
                'result_id' => $result->id,
                'evaluator_id' => $result->evaluator_id,
                'rating' => $request->input('rating'),
                'other_option' => $request->input('other'),
                'comment' => $request->input('comment'),
                'status' => EvaluatorCSATForm::STATUS_TYPE_1
            ]);

            foreach ($request->input('reasons') as $reason) {
                $cast
                    ?->evaluatorCSATFormReasonMaping()
                    ->create(['reason_id' => $reason]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Evaluator Rating successfully'
        ]);
    }
}
