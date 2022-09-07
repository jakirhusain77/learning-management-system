<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class StandAloneEnrollmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'created_at'
                ])
            ),
            'enrollmentId' => $this->id,
            'enrollmentCode' => $this->enrollment_code,
            'course' => $this->getCourse($this->course),
            'batch' => $this->getBatch($this->batch),
            'courseComplition' => $this->getCourseComplition($this->id),
            'exercise' => $this->getExercise()
        ];
    }

    private function getExercise(){
        return [
            'total' => 10,
            'written' => "5/5",
            'subjective' => "5/5"
        ];
    }

    private function getCourseComplition($enrollment_id){
        $enrollment = Enrollment::where('id', $enrollment_id)->first();
        return [
            'progressPercentage' => null,
            'complete' => ($enrollment->completed == 0) ? 'N' : 'Y',
            'completeAt' => $enrollment->completed_at,
            'certificateFile' => $enrollment->certificate_file,
            'requestForCertificate' => ($enrollment->request_for_certificate == 0) ? 'N' : 'Y',
            'mcqValid' => $this->getMcqValid($enrollment->passing_criteria)
        ];
    }

    private function getMcqValid($passing_criteria=null){
        if ($passing_criteria) {
            $criteria = json_decode($passing_criteria, true);
            if (isset($criteria[0]['lms_mcq']) && $criteria[0]['lms_mcq'] == 'Y') {
                $data = 'Y';
            } else {
               $data = 'N';
            }
        } else {
           $data = 'N';
        }
        return $data;
    }

    private function getBatch($batch){
        if(is_null($batch)){
            return null;
        }
        return [
            'batchId' => $batch?->id,
            'batchName' => $batch?->batch_date
        ];
    }

    private function getCourse($course){
        return [
            'courseId'      => $course->id,
            'courseName'    => $course->course_name,
            'courseImage'   => $course->image_path
        ];
    }
}
