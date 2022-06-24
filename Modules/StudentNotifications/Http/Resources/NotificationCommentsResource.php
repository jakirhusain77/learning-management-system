<?php

namespace Modules\StudentNotifications\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;
use Modules\StudentNotifications\Http\Controllers\StudentNotificationsController;

class NotificationCommentsResource extends JsonResource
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
                    'updated_at',
                ])
            ),
            // 'course_name' => $this->course->course_name ,
            // 'modified_date' => $this->created_at,
            // 'pkg_name' => $this->package->name ,
            // 'enrollment_code' => app(StudentMyCoursesController::class)->getEnrollmentCode($this->package->id,$this->course->id),
            // 'status' => 'A' , //Static Data, Need Discussion
            // 'count' => app(StudentMyCoursesController::class)->getCount($this->package->id,$this->course->id)


            'admin_id' => $this->user?->id,
            'admin_name' => $this->user?->full_name,
            'student_id' => $this->student?->id,
            // 'student_name' => $this->student?->full_name,
            'student_name' => $this->get_name($this->user_type),
            'sub_comments' => app(StudentNotificationsController::class)->getSubComments($this->notification_id, $this->id),            
            'updated_at' => null,
            // 'user_type' => "admin",
           
        ];
    }

    private function get_name($user_type){
        if($user_type == "student"){
            return $this->student?->full_name;
        } else{
            return $this->user?->full_name;
        }
    }

   
}