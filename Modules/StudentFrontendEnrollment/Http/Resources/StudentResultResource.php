<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Result\Entities\Result;
use Modules\Topic\Entities\Topic;

class StudentResultResource extends JsonResource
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
                    'updated_at'
                ])
            ),
            // 'submission_last_date' => $this->student_assignment->only('submission_last_date'),
            // 'scores' => $this->resultExerciseScores->map(function($score){
            //     return $score->obtain_marks;
            // }),
            // 'evaluator' => $this->evaluator->only('full_name', 'email', 'phone'),
            // 'question' => $this->student_assignment->assignment->only('assignment_download_file'),


            'added_date' => $this->created_at,
            'assign_code' => $this->student_assignment->assignment->id,
            'assign_id' => $this->student_assignment->assignment->id,
            'assign_no' => null, //static needs change
            'assign_topic' => $this->student_assignment->assignment->topic_id,
            'assign_type' =>  $this->student_assignment->assignment->assignment_type,
            'assignment_downlod_file' =>  $this->student_assignment->assignment->assignment_download_file,
            'bootcamp_id' =>  $this->student_assignment->enrollment->bootcamp_id,
            'courseID' => $this->student_assignment->enrollment->course_id,
            'course_id' => $this->student_assignment->enrollment->course_id,
            'created_at' => $this->created_at,
            'csat_filled_up' => $this->checkCsat($this->student_id,$this->student_assignment->enrollment->id,$this->student_assignment->assignment->id),
            'enrollment_no' => $this->student_assignment->enrollment->enrollment_code,
            'evaluatorEmail' => $this->evaluator->email,
            'evaluatorName' => $this->evaluator->full_name,
            'evaluatorPhone' => $this->evaluator->phone,
            'evaluator_id' =>$this->evaluator_id,
            // 'excersiseChangePlag' => "N",
            // 'feature_assignment' => "N",
            'feedBackFilePath' => "'http' =>//apv3.lawsikho.in/assets/uploads/feedback_file/", //staic needs to change
            'feedback_file_name' =>$this->feedback_file,
            'feedback_to_student' => $this->feedback_to_student,
            'fsubmission_last_date' => $this->student_assignment->submission_last_date,
            // 'is_assignment_sub' => "Y",
            'is_email_sent' => $this->is_email_sent ? 'Sent' : 'Pending',
            // 'is_new_rec' => "Y",
            // 'is_new_result' => "N",
            'is_review_done' => $this->is_review_done ? 'Y' : 'N',
            // 'mail_notification' => "2021-07-21",
            'modified_date' => $this->updated_at,
            'muScore' => $this->getMultiScore($this->resultExerciseScores),
            'org_feedback_file_name' =>  $this->feedback_file_original_name,
            'org_student_file' => "lawsikho_file.docx",
            'package_id' => $this->enrollment->package_id ?? null,
            'pagreq_in_per' => $this->plagiarism_result,
            'prag_ref_file' => $this->plagiarism_result_file,
            'resubmit_counter_value' => $this->countResultForThisSubmission($this->student_assignment->id,$this->student_id),
            'status' => ($this->status != Result::DEACTIVE) ? 'A' : 'D',
            'submitted_date' => $this->submitted_date,
            'submitted_file' => $this->submitted_file,
            'topic_name' => $this->getTopicName($this->student_assignment->assignment->topic_id),
            // 'video_feed_back_done' => "N",
            //'video_feedback_to_student' => "",
            'waive_marks' => $this->waive_marks,

        ];
    }

    private function checkCsat($student_id, $enrollment_id, $assignment_id)
    {
        $data = AssignmentCSATForm::query()
            ->where('assignment_id',$assignment_id)
            ->where('enrollment_id',$enrollment_id)
            ->where('student_id',$student_id)
            ->count();
        return ($data > 0) ? 'Y' : 'N';
    }

    private function getMultiScore($results = null)
    {
        $data =null;

        if($results != null){
            foreach($results as $val){
              $data[] = $val['obtain_marks'];
            }
        }

        return $data;
    }

    private function countResultForThisSubmission($student_assignment_id,$student_id){
        $data = Result::query()
                    ->where('assignment_id', $student_assignment_id)
                    ->where('student_id', $student_id)
                    ->count();
        return $data;
    }

    private function getTopicName($topic_id){
        $data = Topic::query()
                    ->where('id', $topic_id)
                    ->first('title');
        return $data['title'];
    }
}
