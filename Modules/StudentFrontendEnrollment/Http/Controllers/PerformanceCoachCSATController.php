<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;
use Modules\Result\Entities\Result;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitPerformanceCoachCSATRequest;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentEvaluatorCSATRequest;
use Throwable;

class PerformanceCoachCSATController extends Controller
{
    /**
     * @param Result $result
     * @return JsonResponse
     */
    public function performanceCoachCSATFormReason(
        PerformanceCoachCallSchedule $performance_coach_call_schedule
    ): mixed {
        return response()->json([
            'status' => 'success',
            'lowRateOptions' => [
                'question' =>
                    "What do you feel did not go well for you in this call/ with your performance coach?",
                'options' => PerformanceCoachCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "What do you feel did not go well for you in this call/ with your performance coach?"
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'midRateOptions' => [
                'question' =>
                    'How can we improve so that you have a very satisfying experience? ',
                'options' => PerformanceCoachCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        'How can we improve so that you have a very satisfying experience? '
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'highRateOptions' => [
                'question' =>
                    "What did you find most satisfying about the call?",
                'options' => PerformanceCoachCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "What did you find most satisfying about the call?"
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'commonQuestionOptions' => [
                'question' =>
                    "Are there any other problems you are facing with respect to your performance coach?",
                'options' => PerformanceCoachCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "Are there any other problems you are facing with respect to your performance coach?"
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
        SubmitPerformanceCoachCSATRequest $request,
        PerformanceCoachCallSchedule $performance_coach_call_schedule
    ): JsonResponse {
        if (
            $performance_coach_call_schedule->student_id !== auth()->user()->id
        ) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        if ($performance_coach_call_schedule->studentCsatForm()->count() >= 1) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Performance Coach Call CSAT already submitted',
                    'data' => null
                ],
                422
            );
        }

        DB::transaction(static function () use (
            $request,
            $performance_coach_call_schedule
        ) {
            $cast = $performance_coach_call_schedule
                ->studentCsatForm()
                ->create([
                    'student_id' =>
                        $performance_coach_call_schedule->student_id,
                    'call_id' => $performance_coach_call_schedule->id,
                    'performance_coach_id' =>
                        $performance_coach_call_schedule->performance_coach_id,
                    'rating' => $request->input('rating'),
                    'other_option' => $request->input('other'),
                    'comment' => $request->input('comment'),
                    'status' => PerformanceCoachCSATForm::STATUS_TYPE_1
                ]);

            foreach ($request->input('reasons') as $reason) {
                $cast
                    ?->performanceCoachCSATFormReasonMapping()
                    ->create(['reason_id' => $reason]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'PC Call Rating successfully'
        ]);
    }
}
