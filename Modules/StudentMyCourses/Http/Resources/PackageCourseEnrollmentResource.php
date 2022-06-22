<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class PackageCourseEnrollmentResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                ])
            ),
            'course_name' => $this->course->course_name ,
            'course_img' => $this->course->image_path ? $this->course->image_path : "http://lsap.lawsikho.in/assets/images/course-image.jpg",
            'modified_date' => $this->created_at,
            'pkg_name' => $this->package->name ,
            'enrollment_code' => app(StudentMyCoursesController::class)->getEnrollmentCode($this->package->id,$this->course->id,'code'),
            'enrollment_id' => app(StudentMyCoursesController::class)->getEnrollmentCode($this->package->id,$this->course->id,'id'),
            'status' => 'A' , //Static Data, Need Discussion
            'count' => app(StudentMyCoursesController::class)->getCount($this->package->id,$this->course->id)
           
        ];
    }

   
}