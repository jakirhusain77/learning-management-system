<?php

namespace Modules\CourseBatch\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;

class EdmingleBatchResource extends JsonResource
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
           'id'=>$this->id,
           'batchName'=>$this->getBatchName($this->batch_id),
           'courseName'=>$this->getCourseName($this->course_id),
           'tutorName'=>$this->tutor_name,
           'edmingleBatchName'=>$this->edmingle_batch_name
        ];
    }

    private function getBatchName($batchId)
    {
        return CourseBatch::where('id',$batchId)->get('batch_date');
    }

    private function getCourseName($courseId)
    {
        return Course::where('id',$courseId)->get('course_name');
    }
}
