<?php

namespace Modules\StudentClasses\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentClassesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'classId' => $this->id, // occurrence id
            'className' => $this->classes->class_name, // occurrence -> class -> name
            'classStart' => $this->class_start, // occurrence -> class_start
            'duration' => $this->classes->duration, // occurrence -> class -> duration
            'classLink' => $this->classes->zoom_join_url, // occurrence -> class -> zoom_join_url
            'attendance' => $this->classParticipants
                ->where('student_id', auth('student')->user()->id)
                ->first()->is_attended,
            'course_batch' => $this->classes->classCourse
                ->map(function ($course) {
                    return [
                        'courseId' => $course->course->id,
                        'courseName' => $course->course->course_name,
                        'batch' => $course->classCourseBatch
                            ->map(function ($batch) {
                                return [
                                    'batchId' => $batch->batch->id,
                                    'batchName' => $batch->batch->batch_date
                                ];
                            })
                            ->toArray()
                    ];
                })
                ->toArray(),
            'package' => $this->classes->classPackage
                ->map(function ($package) {
                    return [
                        'id' => $package->package->id,
                        'name' => $package->package->name
                    ];
                })
                ->toArray()
        ];
    }
}
