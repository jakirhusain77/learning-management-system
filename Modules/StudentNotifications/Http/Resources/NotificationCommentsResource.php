<?php

namespace Modules\StudentNotifications\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Notification\Entities\NotificationComment;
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
                    'created_at'
                ])
            ),
            // 'course_name' => $this->course->course_name ,
            // 'modified_date' => $this->created_at,
            // 'pkg_name' => $this->package->name ,
            // 'enrollment_code' => app(StudentMyCoursesController::class)->getEnrollmentCode($this->package->id,$this->course->id),
            // 'status' => 'A' , //Static Data, Need Discussion
            // 'count' => app(StudentMyCoursesController::class)->getCount($this->package->id,$this->course->id)

            'created_at' => date("Y-m-d H:i:s", strtotime($this->created_at)),
            // 'admin_id' => $this->user?->id,
            'admin_id' => $this->admin_id($this->user_type),
            // 'admin_name' => $this->user?->full_name,
            'admin_name' => $this->admin_name($this->user_type),
            // 'student_id' => $this->student?->id,
            'student_id' => $this->student_id($this->user_type, $this->parent_id),
            // 'student_name' => $this->student?->full_name,
            // 'student_name' => $this->get_name($this->user_type),
            'student_name' => $this->student_name($this->user_type, $this->parent_id),
            'sub_comments' => app(StudentNotificationsController::class)->getSubComments($this->notification_id, $this->id),            
            'updated_at' => null,
            // 'user_type' => "admin",
           
        ];
    }

    // private function get_name($user_type){
    //     if($user_type == "student"){
    //         return $this->student?->full_name;
    //     } else{
    //         return $this->user?->full_name;
    //     }
    // }

    private function admin_id($user_type){
        if($user_type == "student"){
            return null;
        } else{
            return $this->user?->id;
        }
    }

    private function admin_name($user_type){
        if($user_type == "student"){
            return null;
        } else{
            return $this->user?->full_name;
        }
    }

    private function student_id($user_type, $parent_id){
        if($user_type == "admin"){
            return $this->user?->id;
        } else{
            return $this->student?->id;
        }
    }

    private function student_name($user_type, $parent_id){
        if($user_type == "admin"){
            return $this->user?->full_name;
        } else{
            return $this->student?->full_name;
        }
    }

   
}