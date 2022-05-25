<?php

namespace Modules\StudentAssignment\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultResource;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Enrollment\Entities\Enrollment;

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
            'result' => ResultResource::collection($this->results),
            'assignment' => AssignmentResource::make($this->assignment),
            // 'meta' => $this->meta($this->enrollment),
        ];
    }

    // private function meta($enrollment){
    //     $res = [
    //         'course' => [
    //             'id' => $enrollment->course->id,
    //             'name' => $enrollment->course->course_name
    //         ],
    //         'package' => [
    //             'id' => $enrollment->package->id ?? null,
    //             'name' => $enrollment->package->name ?? null
    //         ]
    //     ];
    //     return $res;
    // }

   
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
