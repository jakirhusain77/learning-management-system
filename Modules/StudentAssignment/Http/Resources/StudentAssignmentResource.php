<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Result\Entities\Result;
use Modules\Result\Http\Resources\ResultResource;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentAssignmentResource extends JsonResource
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
                    'id',
                    'submission_last_date',
                    "submit_counter",
                    'number_of_exercises',
                    'mandatory'
                ])
            ),
            'status' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'added_date' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_date' => $this->updated_at->format('Y-m-d H:i:s'),
            // 'results' => $this->results,
                        
            'oldPlagRecord' => $this->getOldPlagRecord($this->id,$this->enrollment->student_id) , //Not Found in new database (Plag_history_table)
            'plagVal' => $this->getDataFromResultsTable($this->id,'plagVal') ,
            'plag_link' => $this->getDataFromResultsTable($this->id,'plag_link') ,
            'feedback' => $this->getDataFromResultsTable($this->id,'feedback'),
            'plagreq' => ($this->assignment->plagiarism) ? 'Y' : 'N',
            'rating_id' => $this->getReason($this->id,$this->enrollment->student_id),

            // 'enrollment' => StudentAssignmentEnrollmentResource::make($this->enrollment),
            // 'assignment' => StudentAssignmentAssignmentResource ::make($this->assignment),

            'enrollment' => $this->getEnrollmentInfo($this->enrollment),
            'assignment' => $this->getAssignmentInfo($this->assignment),

            'enrollment_type' => $this->get_enrollment_type($this->enrollment),

            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    private function getAssignmentInfo($assignment)
    {
        return [
            'topic' => $assignment->topic->only('title'),
            'assignment_code' => $assignment->assignment_code,
            'word_count' => $assignment->word_count,
            'assignment_download_file' => $assignment->assignment_download_file,
            'plagiarism' =>
                $assignment->plagiarism === Assignment::PLAGIARISM_YES ? 'Yes' : 'No',
            'assignment_type' =>
                $assignment->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'number_of_exercises' => $assignment->number_of_exercises,
            'tags' => TagResource::collection($assignment->tags),
        ];
    }

    private function getEnrollmentInfo($enrollment)
    {
        if ($enrollment->batch) {
            $batch_date = [
                'batch_date' => $enrollment->batch->batch_date
            ];
        } else {
            $batch_date = null;
        }
        return [
            'student' => $enrollment->student->only('full_name', 'email', 'phone'),
            'enrollment_code' => $enrollment->enrollment_code,
            'total_exercises' => $enrollment->total_exercises,
            'witten_exercises_completed' => $this->totalWittenExercisesCompleted(
                $enrollment->student_id,
                $enrollment->id,
                $enrollment->bootcamp_id
            ),
            'witten_exercises' =>
                $enrollment->written_assignments_exercise_count,
            'subjective_exercises_completed' => app(
                CourseCompletionMasterController::class
            )->getSubjectiDoneByStudent($enrollment->student->id, $enrollment->id),
            'subjective_exercises' =>
                $enrollment->subjective_assignments_exercise_count,
            'course' => $enrollment->course->only('id', 'course_name'),
            'batch' => $batch_date
        ];
    }

    private function get_enrollment_type($enrollment)
    {
        if($enrollment->type == Enrollment::PACKAGE_BATCH_ENROLLMENT){
            return 'Package With Batch';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null && $enrollment->package_id == null){
            return 'Standard';
        }
        if($enrollment->bootcamp_id == null && $enrollment->bootcamp_name == null){
            return 'Package';
        }
        return 'Bootcamp';
    }

    private function getReason($student_assignment_id,$student_id)
    {
        $datas = Result::query()
            ->where('assignment_id', $student_assignment_id)
            ->where('student_id', $student_id)
            ->where('status',Result::RESUBMIT)
            ->latest()
            ->first('reason');
        if($datas != null){
            return $datas['reason'];    
        }

        return null;
    }

    private function getOldPlagRecord($student_assignment_id,$student_id){
        $datas = Result::query()
                    ->where('assignment_id', $student_assignment_id)
                    ->where('student_id', $student_id)
                    ->where('status',Result::RESUBMIT)
                    ->latest()
                    ->get()
                    ->toArray();
        $data = null;

        // foreach($datas as $key => $val){
        //     // $data['added_by'] = 
        //     $data[$key]['added_date'] = $val['created_at'];
        //     $data[$key]['assign_code'] = $val['assignment_id'];
        //     $data[$key]['assign_id'] = $val['assignment_id'];
        //     $data[$key]['id'] = $val['id'];
        //     $data[$key]['plag_ref_file'] = $val['plagiarism_result_file'];
        //     $data[$key]['plag_score'] = $val['plagiarism_result'];
        // }
        return $datas;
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

        if($string == "feedback"){
            foreach($data as $val){
                $datas= $val['resubmission_feedback'];
                break;
            }
            return $datas ?? null;
        }


        return null;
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
        if (
            $submitCounter === 0 &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }
        if (
            $status !== StudentAssignment::STATUS_SUBMITTED &&
            $status !== StudentAssignment::STATUS_EVALUATED &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }
        
        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }

        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'Evaluated';
        }

        return 'Pending';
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
}
