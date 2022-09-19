<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentNpsRequest;
use Modules\StudentFrontendEnrollment\Http\Traits\NPSTrait;
use Throwable;

class NPSController extends Controller
{
    use NPSTrait;

    /**
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function show(Enrollment $enrollment): JsonResponse
    {
        if ($enrollment->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }

        if ($enrollment->type == Enrollment::PACKAGE_ENROLLMENT) {
            return response()->json([
                'status' => 'success',
                'message' => 'This is a package enrollment',
                'data' => null
            ]);
        }

        $enrollment->load(['course', 'batch']);

        $nps = $enrollment->npsform();

        if ($nps->count() === 2) {
            return response()->json([
                'status' => 'success',
                'message' =>
                    'Student has submitted both nps for this enrollment',
                'data' => null
            ]);
        }

        if ($nps->count() === 1) {
            if ($enrollment->completed == Enrollment::NOT_COMPLETED) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Enrollment not completed yet',
                    'data' => null
                ]);
            }
            return response()->json([
                'status' => 'success',
                'data' => [
                    'type' => 'Completed',
                    'courseName' => $enrollment->course->course_name,
                    'batchName' => $enrollment->batch->batch_date,
                    'reason' => [
                        'question' =>
                            'We request you to select the reason where you had bad experience',
                        'options' => NPSFormReason::all([
                            'id',
                            'question as name'
                        ])
                    ]
                ]
            ]);
        }

        $firstAssignmentSendLog = $enrollment->first_assignment_send_log;

        if (is_null($firstAssignmentSendLog)) {
            return response()->json([
                'status' => 'success',
                'message' =>
                    'No assignment is assigned to this student against this Enrollment yet',
                'data' => null
            ]);
        }

        if ($firstAssignmentSendLog->created_at->addMonth()->lt(now())) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'type' => 'One Month',
                    'courseName' => $enrollment->course->course_name,
                    'batchName' => $enrollment->batch->batch_date,
                    'reason' => [
                        'question' =>
                            'We request you to select the reason where you had bad experience',
                        'options' => NPSFormReason::all([
                            'id',
                            'question as name'
                        ])
                    ]
                ]
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'one month not completed yet',
            'data' => null
        ]);
    }

    /**
     * @param SubmitStudentNpsRequest $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     * @throws Throwable
     */
    public function submit(
        SubmitStudentNpsRequest $request,
        Enrollment $enrollment
    ): JsonResponse {
        if ($enrollment->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }

        if ($enrollment->type == Enrollment::PACKAGE_ENROLLMENT) {
            return response()->json([
                'status' => 'success',
                'message' => 'This is a package enrollment',
                'data' => null
            ]);
        }

        $nps = $enrollment->npsform();

        if ($nps->count() === 2) {
            return response()->json([
                'status' => 'success',
                'message' =>
                    'Student has submitted both nps for this enrollment',
                'data' => null
            ]);
        }

        if ($nps->count() === 1) {
            if ($enrollment->completed == Enrollment::NOT_COMPLETED) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Enrollment not completed yet',
                    'data' => null
                ]);
            }

            $this->createNps($enrollment, NPSForm::SURVEY_TYPE_2, $request);

            return response()->json([
                'status' => 'success',
                'message' => 'Nps submitted successful'
            ]);
        }

        $firstAssignmentSendLog = $enrollment->first_assignment_send_log;

        if (is_null($firstAssignmentSendLog)) {
            return response()->json([
                'status' => 'success',
                'message' =>
                    'No assignment is assigned to this student against this Enrollment yet',
                'data' => null
            ]);
        }

        if ($firstAssignmentSendLog->created_at->addMonth()->lt(now())) {
            $this->createNps($enrollment, NPSForm::SURVEY_TYPE_1, $request);

            return response()->json([
                'status' => 'success',
                'message' => 'Nps submitted successful'
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'one month not completed yet',
            'data' => null
        ]);
    }

    /**
     * @param Enrollment $enrollment
     * @param $surveyType
     * @param SubmitStudentNpsRequest $request
     * @return mixed
     * @throws Throwable
     */
    private function createNps(
        Enrollment $enrollment,
        $surveyType,
        SubmitStudentNpsRequest $request
    ) {
        if ($request->input('rating') <= 8) {
            return DB::transaction(static function () use (
                $surveyType,
                $enrollment,
                $request
            ) {
                $nps = $enrollment->npsform()->create([
                    'student_id' => $enrollment->student_id,
                    'course_id' => $enrollment->course_id,
                    'batch_id' => $enrollment->batch_id,
                    'survey_type' => $surveyType,
                    'rating' => $request->input('rating'),
                    'reason' => $request->has('reasons')
                        ? NPSForm::REASON_YES
                        : NPSForm::REASON_NO,
                    'experience' => $request->input('description')
                ]);
                if ($request->has('reasons')) {
                    foreach ($request->input('reasons') as $reason) {
                        $nps?->NPSFormReasonsMapping()->create([
                            'reason_id' => $reason
                        ]);
                    }
                }

                return $nps;
            });
        }
        return DB::transaction(static function () use (
            $enrollment,
            $surveyType,
            $request
        ) {
            $nps = $enrollment->npsform()->create([
                'student_id' => $enrollment->student_id,
                'course_id' => $enrollment->course_id,
                'batch_id' => $enrollment->batch_id,
                'survey_type' => $surveyType,
                'rating' => $request->input('rating'),
                'reason' => $request->has('reasons')
                    ? NPSForm::REASON_YES
                    : NPSForm::REASON_NO,
                'suggestions' => $request->input('description')
            ]);
            if ($request->has('reasons')) {
                foreach ($request->input('reasons') as $reason) {
                    $nps?->NPSFormReasonsMapping()->create([
                        'reason_id' => $reason
                    ]);
                }
            }
            return $nps;
        });
    }
}
