<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\StudentAssignment\Entities\StudentAssignment;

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
            'assignment' => $this->assignment->only([
                'id',
                'course_id',
                'topic_id',
                'assignment_code',
                'assignment_type',
                'assignment_download_file',
                'plagiarism',
                'word_count',
                'ref_assignment_no',
                'status',
                'package_id'
            ])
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
