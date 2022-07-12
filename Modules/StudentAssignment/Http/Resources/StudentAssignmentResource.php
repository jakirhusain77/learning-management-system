<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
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
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'updated_by',
                    'enrollment_id',
                    'assignment_id',
                    'status',
                    'package_id',
                    'created_by'
                ])
            ),
            'status' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'added_date' => $this->created_at,
            'updated_date' => $this->updated_at,
            // 'results' => $this->results,
                        
            'oldPlagRecord' => $this->getOldPlagRecord($this->id,$this->enrollment->student_id) , //Not Found in new database (Plag_history_table)
            'plagVal' => $this->getDataFromResultsTable($this->id,'plagVal') ,
            'plag_link' => $this->getDataFromResultsTable($this->id,'plag_link') ,
            'feedback' => $this->getDataFromResultsTable($this->id,'feedback'),
            'plagreq' => ($this->assignment->plagiarism) ? 'Y' : 'N',
            'rating_id' => $this->getReason($this->id,$this->enrollment->student_id),

            // 'enrollment' => EnrollmentResource::make($this->enrollment),
            // 'assignment' => AssignmentResource::make($this->assignment),

            'enrollment_type' => $this->get_enrollment_type($this->enrollment),

            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    private function get_enrollment_type($enrollment)
    {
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
}
