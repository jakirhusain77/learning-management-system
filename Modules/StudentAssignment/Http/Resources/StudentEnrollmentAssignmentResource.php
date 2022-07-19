<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultResource;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Topic\Http\Resources\TopicResource;
use PhpOffice\PhpSpreadsheet\Calculation\Statistical\Distributions\F;

class StudentEnrollmentAssignmentResource extends JsonResource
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
                    'submit_counter'
                ])
            ),
            'status' => $this->checkTheStatus(
                $this->status,
                $this->submit_counter,
                $this->submission_last_date
            ),
            'added_date' => $this->created_at,
            'updated_date' => $this->updated_at,
            'plagiarism_result' => $this->plagValue($this->results),
            // 'oldPlagRecord' => $this->getOldPlagRecord($this->id,$this->enrollment->student_id) ?? [],
            'oldPlagRecord' => $this->results ?? [],
            'reason' => $this->reason($this->results),
            'submitted_date' => $this->submitted_date($this->results),
            'resubmission_feedback' => $this->resubmission_feedback(
                $this->results
            ),
            // 'result' => ResultResource::make($this->latest_result($this->results)),
            'result' => $this->getLatestResultData(
                $this->latest_result($this->results)
            ),
            'assignment' => $this->getAssignmentData($this->assignment)
            // 'assignment' => AssignmentResource::make($this->assignment),
        ];
    }

    private function getLatestResultData($result)
    {
        if (!is_null($result)) {
            return [
                'plagiarism_result_file' => $result->plagiarism_result_file,
                'submitted_date' => $result->submitted_date
            ];
        }

        return null;
    }

    private function getAssignmentData($assignment)
    {
        return [
            'assignment_code' => $assignment->assignment_code,
            'assignment_type' =>
                $assignment->assignment_type === Assignment::TYPE_WRITTEN
                    ? 'Written'
                    : 'Subjective',
            'topic' => TopicResource::make($assignment->topic),
            'plagiarism' =>
                $assignment->plagiarism === Assignment::PLAGIARISM_YES
                    ? 'Yes'
                    : 'No',
            'assignment_download_file' => $assignment->assignment_download_file
        ];
    }

    private function plagValue($result)
    {
        if (count($result)) {
            $lastKey = array_key_last($result->toArray());
            // return $lastKey;
            return $result[$lastKey]['plagiarism_result'];
        }
        return null;
    }

    private function getOldPlagRecord($student_assignment_id, $student_id)
    {
        $datas = Result::query()
            ->where('assignment_id', $student_assignment_id)
            ->where('student_id', $student_id)
            ->where('status', Result::RESUBMIT)
            ->get()
            ->toArray();
        $data = null;

        foreach ($datas as $key => $val) {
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

    private function reason($result)
    {
        if (count($result)) {
            $lastKey = array_key_last($result->toArray());
            return $result[$lastKey]['reason'];
        }
        return null;
    }

    private function submitted_date($result)
    {
        if (count($result)) {
            $lastKey = array_key_last($result->toArray());
            return $result[$lastKey]['submitted_date'];
        }
        return null;
    }

    private function resubmission_feedback($result)
    {
        if (count($result)) {
            $lastKey = array_key_last($result->toArray());
            return $result[$lastKey]['resubmission_feedback'];
        }
        return null;
    }

    private function latest_result($result)
    {
        if (count($result)) {
            $lastKey = array_key_last($result->toArray());
            return $result[$lastKey];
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
    ): string
    {
        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }
        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'Evaluated';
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
