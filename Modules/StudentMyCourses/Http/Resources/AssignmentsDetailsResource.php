<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;

class AssignmentsDetailsResource extends JsonResource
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
                    'updated_by',
                    'created_at'
                ])
            ),
            'assignment_code' => $this->id,
            'assignment_downlod_file' => $this->assignment->assignment_download_file,
            'assignment_no' => 1, // static need discussion
            'assignment_status' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'all_videos' => $this->getAllVideo($this->assignment->topic->id,$this->enrollment->student_id,$this->id),
            'assignment_tag' => $this->getTags($this->assignment->tags),
            'assignment_topic' => $this->assignment->topic->id,
            'assignment_type' => $this->assignment->assignment_type,
            'batch_name' => $this->enrollment->batch->batch_date ?? 0,
            'courseCatId' => $this->enrollment->course->category->id,
            'course_expiry_date' => $this->enrollment->course_expiry_date,
            'creation_date' => $this->created_at,
            'csatForm' => $this->checkCsat($this->id,$this->enrollment->student_id),
            'duration_days' => $this->enrollment->course->duration_days,
            'enrollment_code' => $this->enrollment->enrollment_code,
            'featureOrgFile' => $this->getFeatureAssignmentDetails($this->enrollment->course->id,$this->assignment->topic->id,'featureOrgFile'),
            'featureSubFile' => $this->getFeatureAssignmentDetails($this->enrollment->course->id,$this->assignment->topic->id,'featureSubFile'),
            'featureTopic' => $this->assignment->topic->title,
            'featureassignFilePath' => "Static link", //This needs tobe dynamic
            'feedback' => $this->getFeedback($this->id,$this->enrollment->student_id),
            'is_active_enroll' => $this->isActiveEnroll($this->created_at,$this->enrollment->course_expiry_date,$this->enrollment->course->duration_days),
            'is_assignment_submitted' => (($this->status == 3) || ($this->status == 5)) ? 'Y' : 'N',
            'is_email_sent' => $this->getDataFromResultsTable($this->id,'is_email_sent'),
            'is_new_assignment' => ($this->submit_counter == 0) ? 'Y' : 'N',
            'mandatory' => ($this->mandatory == 0) ? 'N' : 'Y',
            'modified_date' => $this->updated_at,
            'numberOfExcersise' => $this->number_of_exercises,
            'oldPlagRecord' => $this->getOldPlagRecord($this->id,$this->enrollment->student_id) ?? [], //Not Found in new database (Plag_history_table)
            'plagVal' => $this->getDataFromResultsTable($this->id,'plagVal') ,
            'plag_link' => $this->getDataFromResultsTable($this->id,'plag_link') ,
            'plagreq' => ($this->assignment->plagiarism) ? 'Y' : 'N',
            'rating_id' => $this->getReason($this->id,$this->enrollment->student_id),   // Static not present in new database 
            
            'resubmit_counter' => $this->submit_counter,
            'resubmit_counter_value' => $this->countResultForThisSubmission($this->id,$this->enrollment->student_id), /** not in new database */
            'review_done' => $this->getDataFromResultsTable($this->id,'review_done'),
            'status' => (($this->status == 1) || ($this->status == 2)) ? 'A' : 'D',
            'student_batch_id' => $this->enrollment->batch->id ?? null,
            'student_course_batch_id' => $this->enrollment->id,
            'student_course_id' => $this->enrollment->course->id ,
            'submission_last_date' => $this->submission_last_date,
            'tagName' => $this->getTagName($this->assignment->tags),
            'tm_pid' => null,  //Not sure what is it
            'topicId' => $this->assignment->topic->id,
            'topic_name' => $this->assignment->topic->title,
            'total_vidio_link' => $this->getTotalVideoLink($this->assignment->topic->id),
            'wordcount' => $this->assignment->word_count ,
        ];
    }


    private function getReason($student_assignment_id,$student_id)
    {
        $datas = Result::query()
            ->where('assignment_id', $student_assignment_id)
            ->where('student_id', $student_id)
            ->where('status',Result::RESUBMIT)
            ->first('reason');
        if($datas != null){
            if($datas['reason'] == Result::REASON_ONE){
                return 1;
            }
            if($datas['reason'] == Result::REASON_TWO){
                return 2;
            }
            if($datas['reason'] == Result::REASON_THREE){
                return 3;
            }
            if($datas['reason'] == Result::REASON_FOUR){
                return 4;
            }
        }

        return null;
    }


     private function getAllVideo($topic_id,$student_id,$student_assignment_id){
            
        $datas = TopicDocDetail::query()
                    ->where('topic_id',$topic_id)
                    ->get()->toArray();
       $data = null;

        foreach($datas as $key => $val){
            $data[$key]['video_link'] = $val['link'];
            $data[$key]['video_title'] = $val['title'];

            $video_data = StudentAssignmentVideoMapping::query()
                            ->where('topic_doc_details_id',$val['id'])
                            ->where('assignment_id',$student_assignment_id)
                            ->where('student_id',$student_id)
                            ->first();
            if($video_data){
                $data[$key]['vComment'] = $video_data['comment'];
                $data[$key]['vRating'] = $video_data['rating'];
                $data[$key]['vedioRatingDone'] = 'Y';
            } else {
                $data[$key]['vedioRatingDone'] = 'N';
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

    private function getOldPlagRecord($student_assignment_id,$student_id){
        $datas = Result::query()
                    ->where('assignment_id', $student_assignment_id)
                    ->where('student_id', $student_id)
                    ->where('status',Result::RESUBMIT)
                    ->get()
                    ->toArray();
        $data = null;

        foreach($datas as $key => $val){
            // $data['added_by'] = 
            $data[$key]['added_date'] = $val['created_at'];
            $data[$key]['assign_code'] = $val['assignment_id'];
            $data[$key]['assign_id'] = $val['assignment_id'];
            $data[$key]['id'] = $val['id'];
            $data[$key]['plag_ref_file'] = $val['plagiarism_result_file'];
            $data[$key]['plag_score'] = $val['plagiarism_result'];
        }
        return $data;
    }

    private function getTotalVideoLink($topic_id){

        $data = TopicDocDetail::query()
                        ->where('topic_id',$topic_id)
                        ->count();
         
        return $data;
    }

    private function getFeatureAssignmentDetails($course_id,$topic_id,$string){
        $datas = null;

        $data = CourseFeaturedAssignmentMapping::query()
                            ->where('course_id', $course_id)
                            ->where('topic_id', $topic_id)
                            ->where('status',1)
                            ->orderBY('created_at','ASC')
                            ->get();

        if($string == "featureOrgFile" || $string == "featureSubFile"){
            foreach($data as $val){
                $datas= $val['submitted_file'];
                break;
            }
           return $datas;
        }


    }

    private function getDataFromResultsTable($student_assignment_id,$string){
        $datas = null;
        $data = Result::query()
                ->where('assignment_id',$student_assignment_id)
                ->latest()
                ->get();
        if($string == "is_email_sent"){
            foreach($data as $val){
                $datas= $val['is_email_sent'];
                break;
            }
            return ($datas == 0) ? 'Pending' : 'Sent';
        }

        if($string == "plagVal"){
            foreach($data as $val){
                $datas= $val['plagiarism_result'];
                break;
            }
            return $datas;
        }

        if($string == "plag_link"){
            foreach($data as $val){
                $datas= $val['plagiarism_result_file'];
                break;
            }
            return $datas;
        }

        if($string == "review_done"){
            foreach($data as $val){
                $datas= $val['is_review_done'];
                break;
            }
            return ($datas == 0) ? 'N' : 'Y';
        }


        return null;
    }

    private function checkCsat($student_assignment_id,$student_id){
        
        $data = AssignmentCSATForm::query()
                    ->where('assignment_id',$student_assignment_id)
                    ->where('student_id',$student_id)
                    ->count();
        return ($data > 0) ? 'Y' : 'N';
    }

    private function isActiveEnroll($created_at,$expiry_date = null,$duration)
    {
        if ($expiry_date !== null) {
            $enrollmentDt = $expiry_date;
        } else {
            $enrollmentDt = $created_at;
        }

        $enrollmentLastDate =  strtotime("+" . $duration . " days", strtotime($enrollmentDt));

        return (strtotime($enrollmentDt) <= $enrollmentLastDate) ? "Y" : "N";
    }

    private function getFeedback($student_assignment_id,$student_id){
        
        $data = Result::query()
                    ->where('assignment_id',$student_assignment_id)
                    ->where('student_id',$student_id)
                    ->latest()
                    ->get('resubmission_feedback')
                    ->toArray();
        $datas=null;
        foreach($data as $val){
            $datas = $val['resubmission_feedback'];
            break;
        }
        return $datas;
    }

    private function getTags($tags)
    {  
        $data = null;

         foreach($tags->toArray() as $val){
             $data[]= $val['id'];
         }

         if($data !== null){
             $data = implode(',',$data);
         }

         return $data;
    }

    private function getTagName($tags)
    {  
        $data = [];

         foreach($tags->toArray() as $val){
             $data[]= $val['name']['en'];
         }

         return $data;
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
