<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\NPS\Entities\NPSFormReason;

class NPSFormResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $reasonGroups = collect($this->NPSFormReasonsMappingV2)->groupBy(
            'reason_parent_id'
        );

        $reasonData = [];
        $i = 1;
        foreach ($reasonGroups as $reasonGroup) {
            $question = NPSFormReason::where(
                'id',
                $reasonGroup->first()->reason_parent_id
            )
                ->pluck('question')
                ->first();

            $options = [];
            foreach ($reasonGroup as $reason) {
                $option = NPSFormReason::where('id', $reason->reason_id)
                    ->pluck('question')
                    ->first();

                $options[] = $option;
            }

            if ($i == 1) {
                $key = 'reason';
            } else {
                $key = 'reason' . $i;
            }
            $reasonData[$key] = [
                'question' => $question,
                'options' => $options
            ];

            $i++;
        }

        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'experience' => $this->experience,
            'suggestions' => $this->suggestions,
            'created_at' => $this->created_at->toISOString(),
            'survey_duration' => $this->survey_type . ' days',
            'student' => [
                'id' => $this->student->id,
                'full_name' => $this->student->full_name,
                'email' => $this->student->email,
                'country_code' => optional($this->student->countryRelation)
                    ->phone_code,
                'phone' => $this->student->phone
            ],
            'submitted_date' => $this->created_at->format('Y-m-d H:i:s'),
            'courses' => $this->courses($this->student?->enrollments),
            'bootcamp' => $this->bootcamp($this->student?->enrollments),
            'packages' => $this->getPackages($this->student?->enrollments)
        ] + $reasonData;
    }

    public function courses($enrollments)
    {
        $courses = [];

        foreach ($enrollments as $enrollment) {
            if (
                $enrollment->bootcamp_name === null &&
                $enrollment->package_id === null
            ) {
                $courses[] = $enrollment->course->course_name;
            }
        }

        $uniqueCourses = array_unique($courses);

        return $uniqueCourses;
    }

    public function bootcamp($enrollments)
    {
        $bootcamps = [];

        foreach ($enrollments as $enrollment) {
            if (
                $enrollment->bootcamp_id !== null &&
                $enrollment->package_id === null
            ) {
                $bootcamps[] = $enrollment->bootcamp->name;
            }
        }
        $uniquePackages = array_unique($bootcamps);

        return $uniquePackages;
    }

    public function getPackages($enrollments)
    {
        $packages = [];

        foreach ($enrollments as $enrollment) {
            if ($enrollment->package_id !== null) {
                $packages[] = $enrollment->package->name;
            }
        }

        $uniquePackages = array_unique($packages);

        return $uniquePackages;
    }
}
