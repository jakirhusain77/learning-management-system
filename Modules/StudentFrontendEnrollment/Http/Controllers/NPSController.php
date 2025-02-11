<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Entities\NPSFormV2;
use Modules\NPS\Jobs\InsertNPSReportData;
use Modules\NPS\Transformers\NPSFormReasonResource;
use Modules\Student\Entities\Student;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentNpsRequest;
use Modules\StudentFrontendEnrollment\Http\Traits\NPSTrait;
use Modules\Webhook\Events\WebhookTriggered;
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

    /**
     * @return mixed
     * This method will check if NPS is due for student or not if it is due then sent nps type and question
     */
    public function checkNpsDue()
    {
        $staticDate = env('STATIC_ENROLLMENT_DATE' ?? '2023-01-01 00:00:00');

        $oldestActiveEnrollmentCreatedAt = Student::where('id', auth('student')->user()->id)
            ->where('created_at', '>', $staticDate)
            ->pluck('created_at')
            ->first();

        if(!$oldestActiveEnrollmentCreatedAt){
            return response()->json([
                'status' => 'success',
                'message' =>
                'Student is enrolled in old date, Not eligible for NPS',
                'data' => null
            ]);
        }

        // get the days from now to oldest active enrollment
        $days = now()->diffInDays($oldestActiveEnrollmentCreatedAt);

        // if days is greater than 44 then check if nps is due or not
        if ($days > env('NPS_DUE_DAYS')) {
            $dueNps = $this->getDueNps($days);

            if ($dueNps == 0) {
                return response()->json([
                    'status' => 'success',
                    'message' =>
                    'No Nps is Pending for this student',
                    'data' => null
                ]);
            } else {
                $parentQuestionsWithSubQuestions = NPSFormReason::where('parent_id' , 0)
                ->with('NPSFormSubQuestions')->get();
                // dd($parentQuestionsWithSubQuestions);
                $npsQuestion = [
                    'type' => $dueNps,
                ];
                $i = 1;
                foreach ($parentQuestionsWithSubQuestions as $question) {
                    if ($i == 1) {
                        $npsQuestion['reason'] = new NPSFormReasonResource($question);
                    } else {
                        $npsQuestion['reason' . $i] = new NPSFormReasonResource($question);
                    }
                    $i++;
                }

                return response()->json([
                    'status' => 'success',
                    'data' => $npsQuestion
                ]);
            }
        } else {
            return response()->json([
                'status' => 'success',
                'message' =>
                'Not eligible to submit nps as not completed 44 days',
                'data' => null
            ]);
        }
    }

    public function getDueNps($days)
    {
        // get how many nps should be submiited by this student
        $submittedNpsCount = NPSFormV2::where('student_id', auth('student')->user()->id)
            ->get()->count();

        // get how many nps should be submiited from created at to now divided by 44
        $npsCount = intval($days / env('NPS_DUE_DAYS'));
        
        $npsDuesDays = env('NPS_DUE_DAYS') + 1;

        $dueNps = $npsCount * $npsDuesDays;
        
        $submitedNps = NPSFormV2::where('student_id', auth('student')->user()->id)
                ->pluck('survey_type')
                ->toArray();
                // dd($submitedNps);
        if(in_array($dueNps,$submitedNps)){
            return 0;
        }

        // if no nps is submit then send 45 days nps id due
        if ($submittedNpsCount < 1) {
            return $npsCount * $npsDuesDays;
        } else {
            // if submittedNpsCount is equal to npsCount then No Nps is due
            $dueNps = $submittedNpsCount == $npsCount ? 0 : $npsCount * $npsDuesDays;
            return $dueNps;
        }
    }

    /**
     * @param Request $request
     * This method will be used to save nps in nps_form_v2 table with reasons
     */

    public function submitNps(SubmitStudentNpsRequest $request)
    {
        // Check if NPS is already submitted
        $isNPSalreadySubmitted = NPSFormV2::where([
            'student_id' => auth('student')->user()->id,
            'survey_type' => $request['type']
        ])->exists();

        if ($isNPSalreadySubmitted) {
            return response()->json([
                'status' => 'error',
                'message' => "You have already responded"
            ]);
        } else {
            // Create NPS
            if ($this->createNewNps($request)) {
                // Return Success Response
                $this->triggerNPSSubmitEvent($request,'NPS.Submitted.AP');
                return response()->json([
                    'status' => 'success',
                    'message' => 'Thank you for your responses.'
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => "We are currently unable to save your responses. Please try again later."
                ]);
            }
        }
    }

    /**
     * @param Request $request
     * This method will be used to save nps in nps_form_v2 table with reasons
     */

    private function createNewNps($request)
    {
        try {
            return DB::transaction(static function () use ($request) {
                // Create NPS Form
                $nps = NPSFormV2::create([
                    'student_id' => auth('student')->user()->id,
                    'survey_type' => $request['type'],
                    'rating' => $request['rating'],
                    'reason' => $request['reason'] ? NPSFormV2::REASON_YES : NPSFormV2::REASON_NO,
                    'experience' => $request['rating'] <= 8 ? $request['description'] : null,
                    'suggestions' => $request['rating'] > 8 ? $request['description'] : null,
                ]);

                // Add reasons if provided

                $reasonFields = ['reason', 'reason2'];
                foreach ($reasonFields as $field) {
                    if ($request->has($field)) {
                        foreach ($request->input($field) as $reason) {
                            if ($npsReason = NPSFormReason::find($reason)) {
                                $nps->NPSFormReasonsMappingV2()->create([
                                    'reason_id' => $npsReason->id,
                                    'reason_parent_id' => $npsReason->parent_id,
                                ]);
                            }
                        }
                     }
                }

                // Dispatch job to insert nps calculated data in nps reports table for courses, bootcamps, and pacakges
                InsertNPSReportData::dispatch(auth('student')->user()->id, $nps);


                return true;
            });
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    public function triggerNPSSubmitEvent($request,$event)
    {
        $studentId = auth('student')->user()->id;
        $student = Student::where('id',$studentId)->get();
        event(new WebhookTriggered($event, [
            'type' => 'ap_nps',
            'actionType' => "NPS Submitted",
            'actionDescription' => "NPS Submitted for Survey Type : " . $request['type'] . "days",
            'student' => $student->first(),
            'enrollmentId' => " ",
            'timestamp' => now(),
            'display_json' => [
                "survey_type" => $request['type']
            ]
        ]));
    }
}
