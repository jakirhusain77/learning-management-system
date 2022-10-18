<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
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
            'enrollmentId' => $this->id,
            'enrollmentCode' => $this->enrollment_code,
            'course' => $this->getCourse($this->course),
            'batch' => $this->getBatch($this->batch),
            'courseComplition' => $this->getCourseComplition($this->id),
            'exercise' => [
                'total' => $this->getTotalAssignment($this->id,'given_assignment'),
                'written' => $this->totalWittenExercisesCompleted(
                    $this->student_id,
                    $this->id,
                    $this->bootcamp_id
                ) ."/". $this->getTotalAssignment($this->id,'total_writing_assignment'),
                'subjective' => app(
                    CourseCompletionMasterController::class
                )->getSubjectiDoneByStudent($this->student->id, $this->id) ."/". $this->getTotalAssignment($this->id,'total_weekly_assignment'),
            ]
        ];
    }

    private function totalWittenExercisesCompleted(
        $student_id,
        $enrollment_id,
        $bootcamp_id
    ) {
        $data = 0;
        if ($bootcamp_id !== null) {
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent(
                $student_id,
                $enrollment_id,
                $bootcamp_id
            );

            return $data;
        }

        $data = app(
            CourseCompletionMasterController::class
        )->getWrittenDoneByStudent($student_id, $enrollment_id);

        return $data;
    }

    private function getTotalAssignment($id,$var){
        $data = app(StudentMyCoursesController::class)->exerciseCalculation($id);
        
        if($var == 'given_assignment'){
            return $data['given_assignment'];
        }

        if($var == 'submit_assignment'){
            return $data['submit_assignment'];
        }

        if($var == 'submit_percentage'){
            return $data['submit_percentage'];
        }

        if($var == 'total_submitted_weekly_assignment'){
            return $data['total_submitted_weekly_assignment'];
        }

        if($var == 'total_submitted_writing_assignment'){
            return $data['total_submitted_writing_assignment'];
        }

        if($var == 'total_weekly_assignment'){
            return $data['total_weekly_assignment'];
        }

        if($var == 'total_writing_assignment'){
            return $data['total_writing_assignment'];
        }


    }

    private function getCourseComplition($enrollment_id){
        $enrollment = Enrollment::where('id', $enrollment_id)->first();
        return [
            'progressPercentage' => $enrollment->current_percent,
            'complete' => ($enrollment->completed == 0) ? 'N' : 'Y',
            'completeAt' => $enrollment->completed_at,
            'certificateFile' => $enrollment->certificate_file ?? null,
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
