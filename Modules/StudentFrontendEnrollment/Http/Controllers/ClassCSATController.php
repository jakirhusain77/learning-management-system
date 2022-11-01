<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentClassCSATRequest;
use Modules\StudentFrontendEnrollment\Http\Traits\ClassCSATTrait;
use Throwable;

class ClassCSATController extends Controller
{
    use ClassCSATTrait;

    /**
     * @param $classCode
     * @return JsonResponse
     */
    public function classCSATFormReason($classCode): JsonResponse
    {
        $classId = base64_decode($classCode);

        $class = ClassOccurranceDate::query()
            ->whereRelation(
                'classParticipants',
                'student_id',
                '=', auth('student')->user()->id
            )->where('id', $classId)
            ->first();

        if (!$class) {
            return response()->json([
                "status" => "error",
                "message" => "Student doesn't belongs in this class"
            ]);
        }

        return response()->json([
            "status" => "success",
            "course" => implode(
                ',',
                $class
                    ->classes
                    ->classCourse()
                    ->with('course')
                    ->get()
                    ->pluck(['course'])
                    ->pluck('course_name')
                    ->toArray()
            ),
            "package" => implode(
                ',',
                $class
                    ->classes
                    ->classPackage()
                    ->with('package')
                    ->get()
                    ->pluck(['package'])
                    ->pluck('name')
                    ->toArray()
            ),
            "class" => $class
                ->classes->class_name,
            "Expert" => implode(
                ',',
                $class
                    ->classes
                    ->classExpert
                    ->pluck('expert_name')
                    ->toArray()
            ),
            'lowRateOptions' => [
                'question' =>
                    "Please help us understand how we can improve your experience of attending classes further and make it superlative.",
                'options' => ClassCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "Please help us understand how we can improve your experience of attending classes further and make it superlative."
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'midRateOptions' => [
                'question' =>
                    'We are sorry to hear that your experience did not match your expectations. Please help us in understanding where we fell short so that we can ensure immediate measures to improve your overall experience',
                'options' => ClassCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        'We are sorry to hear that your experience did not match your expectations. Please help us in understanding where we fell short so that we can ensure immediate measures to improve your overall experience'
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ],
            'highRateOptions' => [
                'question' =>
                    "What did you find most valuable in your experience so far?",
                'options' => ClassCSATFormReason::query()
                    ->where(
                        'question',
                        '=',
                        "What did you find most valuable in your experience so far?"
                    )
                    ->first()
                    ?->children()
                    ->get(['id', 'question as name'])
            ]
        ]);
    }

    /**
     * @param SubmitStudentClassCSATRequest $request
     * @param $classCode
     * @return JsonResponse
     * @throws Throwable
     */
    public function submit(
        SubmitStudentClassCSATRequest $request,
                                      $classCode
    ): JsonResponse
    {
        $classId = base64_decode($classCode);
        $class = ClassOccurranceDate::query()->findOrFail($classId);

        if ($class->class_csat_form()->count() >= 1) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Class CSAT already submitted',
                    'data' => null
                ],
                422
            );
        }

        DB::transaction(static function () use ($request, $class) {
            $cast = $class->class_csat_form()->create([
                'student_id' => auth('student')->user()->id,
                'class_date_relation_id' => $class->id,
                'rating' => $request->input('rating'),
                'comment' => $request->input('comment'),
                'status' => ClassCSATForm::ACTIVE
            ]);

            foreach ($request->input('reasons') as $reason) {
                $cast
                    ?->classCSATFormReasonMaping()
                    ->create(['reason_id' => $reason]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Class Rating Successfully'
        ]);
    }
}
