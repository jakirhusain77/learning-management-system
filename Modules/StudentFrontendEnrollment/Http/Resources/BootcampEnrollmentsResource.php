<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use JsonSerializable;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\CourseCompletionMaster\Http\Traits\CourseCompletionMasterHelpers;
use Modules\Enrollment\Entities\Enrollment;

class BootcampEnrollmentsResource extends JsonResource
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
            'batch' => [
                'batchId' => $this->batch?->id,
                'batchName' => $this->batch?->batch_date
            ],
            'writtenAssignment' => $this->getWrittenAssignment($this),
            'courseCompletion' => [
                'progressPercentage' => $this->current_percent,
                'complete' => ($this->completed == Enrollment::COMPLETED
                    ? 'Y'
                    : 'N'),
                'completeAt' => $this->completed_at,
                'certificateFile' => $this->certificate_file,
                'requestForCertificate' => ($this->request_for_certificate == 1
                    ? 'Y'
                    : 'N'),
                'mcqValid' => $this->mcqValid($this->passing_criteria) ?? 'N'
            ],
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

    // CHECK IF BOOTCAMP WRITTEN
    private function getWrittenAssignment($enrollment){
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where('id', $enrollment->id)->first();
        $writing_course_enrollment = null;
        if($bootcamp_enrollment->bootcamp_id != null){
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                                        ->when(
                                            $bootcamp_id,
                                            fn(Builder $builder) => $builder->whereRelation(
                                                'course',
                                                fn(Builder $builder) => $builder->whereRelation(
                                                    'category',
                                                    'course_category_id',
                                                    8
                                                )
                                            )
                                        )
                                        ->where('student_id', $enrollment->student_id)
                                        ->where('bootcamp_id', $enrollment->bootcamp_id)
                                        ->first();
            if($writing_course_enrollment != null){
                if($writing_course_enrollment->id == $enrollment->id){
                    return 'Y';
                } else{
                    return 'N';
                }
            } else{ 
                return 'N';
            }
        } else{
            return 'N';
        }

    }
}
