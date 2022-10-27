<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\CourseCompletionMaster\Http\Traits\CourseCompletionMasterHelpers;
use Modules\Enrollment\Entities\Enrollment;

class PackageEnrollmentsResource extends JsonResource
{
    use CourseCompletionMasterHelpers;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'enrollmentId' => $this->id,
            'enrollmentCode' => $this->enrollment_code,
            'course' => [
                'courseId' => $this->course?->id,
                'courseName' => $this->course?->course_name,
                'courseImage' => $this->course?->image_path
            ],
            'batch' => $this->when($request->batchAccess === 'Y', [
                'batchId' => $this->batch?->id,
                'batchName' => $this->batch?->batch_date
            ]),
            'courseCompletion' => $this->when($request->batchAccess === 'Y', [
                'progressPercentage' => $this->current_percent,
                'complete' => ($this->completed = Enrollment::COMPLETED
                    ? 'Y'
                    : 'N'),
                'completeAt' => $this->completed_at,
                'certificateFile' => $this->certificate_file,
                'requestForCertificate' => ($this->request_for_certificate = 1
                    ? 'Y'
                    : 'N'),
                'mcqValid' => $this->mcqValid($this->passing_criteria) ?? 'N'
            ]),
            'exercise' => [
                'total' => $this->total_exercises ?? 0,
                'written' => 
                    $this->totalWittenExercisesCompleted(
                        $this->student_id,
                        $this->id,
                        $this->bootcamp_id
                    ) . 
                    '/' .
                    $this->written_assignments_exercise_count,
                'subjective' =>
                    app(
                        CourseCompletionMasterController::class
                    )->getSubjectiDoneByStudent($this->student->id, $this->id) . 
                    '/' . 
                    $this->subjective_assignments_exercise_count
            ]
        ];
    }
}
