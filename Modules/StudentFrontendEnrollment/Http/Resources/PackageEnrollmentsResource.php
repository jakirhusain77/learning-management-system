<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PackageEnrollmentsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'enrollmentId' => $this->id,
            'enrollmentCode' => $this->enrollment_code,
            'course' => [
                'courseId' => $this->course?->id,
                'courseName' => $this->course?->course_name,
                'courseImage' => $this->course?->image_path
            ],
            'batch' => [
                'batchId' => $this->batch?->id,
                'batchName' => $this->batch?->batch_date
            ],
            'courseCompletion' => [
                'progressPercentage' => 40,
                'complete' => 'Y',
                'completeAt' => '10-10-2022 19:18',
                'certificateFile' =>
                    'https://assignment-portal-api-staging.lawsikho.in/asset/certificateFile.pdf',
                'requestForCertificate' => 'Y',
                'mcqValid' => 'Y'
            ],
            'exercise' => [
                'total' => $this->total_exercises,
                'written' => '5/5',
                'subjective' => '5/5'
            ]
        ];
    }
}
