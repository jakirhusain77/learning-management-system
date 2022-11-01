<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentFrontendEnrollment\Http\Requests\SubmitStudentEvaluatorCSATRequest;
use Modules\StudentFrontendEnrollment\Http\Traits\AssignmentCSATTrait;
use Throwable;

class AssignmentCSATController extends Controller
{
    use AssignmentCSATTrait;

    /**
     * @throws Throwable
     */
    public function submit(
        SubmitStudentEvaluatorCSATRequest $request,
        StudentAssignment $studentAssignment
    ): JsonResponse {
        $studentAssignment->load(['enrollment']);
        if (
            $studentAssignment->enrollment->student_id !==
            auth('student')->user()->id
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
        if ($studentAssignment->assignmentCsatForm()->count() >= 1) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Assignment CSAT already submitted',
                    'data' => null
                ],
                422
            );
        }

        DB::transaction(static function () use ($request, $studentAssignment) {
            $cast = $studentAssignment->assignmentCsatForm()->create([
                'student_id' => $studentAssignment->enrollment->student_id, //needs to be dynamic
                'enrollment_id' => $studentAssignment->enrollment_id ?? null,
                'assignment_id' => $studentAssignment->id,
                'package_id' =>
                    $studentAssignment->enrollment->package_id ?? null,
                'course_id' => $studentAssignment->enrollment->course_id,
                'batch_id' => $studentAssignment->enrollment->batch_id,
                'rating' => $request->input('rating'),
                'comment' => $request->input('comment')
            ]);

            foreach ($request->input('reasons') as $reason) {
                $cast
                    ?->assignmentCSATFormReasonsMapping()
                    ->create(['reason_id' => $reason]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Assignment Rating Successfully'
        ]);
    }
}
