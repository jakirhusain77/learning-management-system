<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;

class NewAssignmentDetailsResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'created_at'
                ])
            ),
            'assignmentId' => $this->assignment_id,
            'assignmentCode' => $this->assignment->assignment_code,
            'SubmissionLastDate' => $this->submission_last_date,
            'createdAt' => $this->created_at ? date('Y-m-d h:i:s a', strtotime($this->created_at)) : null,
            'createdBy' => $this->creator->full_name,
            'questionLink' => $this->assignment->assignment_download_file,
            'numberOfExersise' => $this->number_of_exercises,
            'minimumWord' => $this->assignment->word_count,
            'featureAssignmentLink' => null,
            'assignmentType' => ($this->assignment->assignment_type == 0) ? 'subjective' : 'written',
            'assignmentStatus' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'topic' => $this->getTopic($this->assignment->topic),
            'noteDetails' => $this->getNoteDetails(),
            'tag' => $this->getTag($this->assignment->tags),
            'resubmit' => $this->getReSubmit($this->submit_counter),
            'plag' => $this->getPlag()
        ];
    }

    private function getPlag(){
        return [
            'score' => 1,
            'file' => 'hi',
            'oldflag' => [[
                'score' => 1,
                'file' => 1
            ]],
            'resultScore' => [[
                'id' => 1,
                'serialNumber' => 1,
                'obtainMarks' => 1,
                'totalMarks' => 1
            ]]
        ];
    }

    private function getReSubmit($submit_counter){
        return [
            'counter' => $submit_counter,
            'reason' => 'no val',
            'feedback' => 'no val'
        ];
    }

    private function getTag($tags){
        $data = [];

         foreach($tags->toArray() as $val){
             $data[]= $val['name']['en'];
         }

         return $data;
    }

    private function getNoteDetails(){
        $data = [
            'id' => 1,
            'title' => 1,
            'link' => 1,
            'note' => 1,
            'rating' => [
                'rating' => 4,
                'comment' => 'good'
            ]
        ];
        return [$data];
    }

    private function getTopic($topic){
        return [
            'id' => $topic->id,
            'name' => $topic->title
        ];
    }

    /**
     * @param $status
     * @param $submitCounter
     * @param $submission_last_date
     * @return string
     */
    private function checkTheStatus(
        $status,
        $submitCounter,
        $submission_last_date
    ): string {
        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }
        if (
            $submitCounter === 0 &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }

        return 'Pending';
    }
}
