<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\StudentAssignment\Entities\StudentAssignment;

class LatestAssignmentResource extends JsonResource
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
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'created_by',
                    'updated_by'
                ])
            ),

            // 'review_done'=> ($this->results->first()->is_review_done == 1 ) ? 'Y' : 'N', 
            'review_done'=> null, 
            'is_assignment_submitted'=> ($this->status != StudentAssignment::STATUS_SUBMITTED) ?  'N' : 'Y', 

            // 'enrollment' => EnrollmentResource::make($this->enrollment)->only('course'),
            // 'assignment' => AssignmentResource::make($this->assignment)->only('topic'),

            // added_date: "2022-05-17"
            // assignment_code: "280548"
            // assignment_downlod_file: "google.com"
            // assignment_no: "1"
            // assignment_status: "Active"
            // assignment_tag: null
            // assignment_topic: "29470"
            // assignment_type: "1"
            // course_name: "Test Diploma course"
            // creation_date: "2022-05-17"
            // csatForm: "N"
            // id: "280548"
            // is_assignment_submitted: "N"
            // is_new_assignment: "Y"
            // mandatory: "N"
            // modified_date: "2022-05-17"
            // numberOfExcersise: "2"
            // plagreq: "N"
            // resubmit_counter: "4"
            // review_done: "N"
            // status: "A"
            // student_batch_id: "56"
            // student_course_batch_id: "13804"
            // student_course_id: "61"
            // submission_last_date: "2022-05-26"
            // tm_pid: null
            // topic_name: "Rerum rerum accusantium aliquam.(Veniam ab.),Voluptatem vel nemo sed officia consequatur non"
            // wordcount: null

            'assignment_downlod_file' => $this->assignment->assignment_download_file,
            'topic_name'  => $this->assignment->topic->title,
        
        ];
    }


}
